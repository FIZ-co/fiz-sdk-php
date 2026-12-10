<?php

declare(strict_types=1);

namespace Fiz\Resources;

use Fiz\FizClient;
use Fiz\Generated\Types;
use Fiz\Pagination;

/**
 * Working documents: table checks (CM, consulta de mesa), the bill shown to
 * the customer to check before the invoice. Created as drafts (no fiscal
 * effect); issuing numbers the document and reports it to the AT. A table
 * check is not an invoice: when the customer pays, issue the invoice with
 * `$fiz->invoices->create()` and `$fiz->invoices->issue()`.
 *
 * @phpstan-import-type RequestOptions from FizClient
 * @phpstan-import-type WorkingDocumentResponseDto from Types
 * @phpstan-import-type WorkingDocumentsController_cancelResponse from Types
 * @phpstan-import-type WorkingDocumentsController_createBody from Types
 * @phpstan-import-type WorkingDocumentsController_createResponse from Types
 * @phpstan-import-type WorkingDocumentsController_findAllListAllQuery from Types
 * @phpstan-import-type WorkingDocumentsController_findAllQuery from Types
 * @phpstan-import-type WorkingDocumentsController_findAllResponse from Types
 * @phpstan-import-type WorkingDocumentsController_findOneResponse from Types
 * @phpstan-import-type WorkingDocumentsController_getPdfQuery from Types
 * @phpstan-import-type WorkingDocumentsController_getPdfResponse from Types
 * @phpstan-import-type WorkingDocumentsController_issueResponse from Types
 */
final class WorkingDocuments extends Resource
{
    /**
     * Creates a draft. Not reported to the AT until `issue`.
     *
     * @param WorkingDocumentsController_createBody $body
     * @param RequestOptions $options
     * @return WorkingDocumentsController_createResponse
     */
    public function create(array $body, array $options = []): array
    {
        return $this->client->call('WorkingDocumentsController_create', ['body' => $body], $options);
    }

    /**
     * @param WorkingDocumentsController_findAllQuery $query
     * @param RequestOptions $options
     * @return WorkingDocumentsController_findAllResponse
     */
    public function list(array $query = [], array $options = []): array
    {
        return $this->client->call('WorkingDocumentsController_findAll', ['query' => $query], $options);
    }

    /**
     * Every working document matching the filters, fetching pages as you iterate.
     *
     * @param WorkingDocumentsController_findAllListAllQuery $query
     * @param RequestOptions $options
     * @return \Generator<int, WorkingDocumentResponseDto, mixed, void>
     */
    public function listAll(array $query = [], array $options = []): \Generator
    {
        // Declared again: PHPStan widens the enums of a type it infers.
        /** @var \Generator<int, WorkingDocumentResponseDto, mixed, void> */
        return Pagination::byOffset(
            fn (array $page): array => $this->client->call('WorkingDocumentsController_findAll', ['query' => $page], $options),
            $query,
        );
    }

    /**
     * @param RequestOptions $options
     * @return WorkingDocumentsController_findOneResponse
     */
    public function retrieve(string $id, array $options = []): array
    {
        return $this->client->call('WorkingDocumentsController_findOne', ['path' => ['id' => $id]], $options);
    }

    /**
     * Issues a draft: numbers it, adds the ATCUD and QR code and reports it to
     * the AT. **Fiscal and irreversible** (with a production key).
     *
     * When the AT is not reached cleanly the API answers 502
     * (`AT_WORKING_DOCUMENT_SYNC_FAILED`): with `atOutcome` `REFUSED` the AT
     * refused it and the document is still a draft, so fix the cause
     * (`atCode`, `atMessage`) and call `issue` again; with `atOutcome`
     * `UNKNOWN`, or none, the AT may have registered it, so do not issue again
     * and contact FIZ support with the exception's `requestId`. A series busy
     * with another issue answers 429 (`RESOURCE_LOCKED`): nothing was issued,
     * call `issue` again. Either retry needs a new Idempotency-Key, which every
     * call gets unless you pass your own `idempotencyKey`.
     *
     * @param RequestOptions $options
     * @return WorkingDocumentsController_issueResponse
     */
    public function issue(string $id, array $options = []): array
    {
        return $this->client->call('WorkingDocumentsController_issue', ['path' => ['id' => $id]], $options);
    }

    /**
     * Cancels an issued document and reports it to the AT. **Fiscal and irreversible.**
     *
     * @param RequestOptions $options
     * @return WorkingDocumentsController_cancelResponse
     */
    public function cancel(string $id, array $options = []): array
    {
        return $this->client->call('WorkingDocumentsController_cancel', ['path' => ['id' => $id]], $options);
    }

    /**
     * Link to the document's PDF (A4). Use `downloadPdf` for the bytes.
     *
     * @param WorkingDocumentsController_getPdfQuery $query
     * @param RequestOptions $options
     * @return WorkingDocumentsController_getPdfResponse
     */
    public function pdf(string $id, array $query = [], array $options = []): array
    {
        return $this->client->call('WorkingDocumentsController_getPdf', ['path' => ['id' => $id], 'query' => $query], $options);
    }

    /**
     * The document's PDF file, as a string of bytes.
     *
     * @param WorkingDocumentsController_getPdfQuery $query
     * @param RequestOptions $options
     */
    public function downloadPdf(string $id, array $query = [], array $options = []): string
    {
        $file = $this->pdf($id, $query, $options);
        return $this->client->download(
            self::requireUrl($file['url'], $id),
            isset($options['timeout']) ? ['timeout' => $options['timeout']] : [],
        );
    }
}
