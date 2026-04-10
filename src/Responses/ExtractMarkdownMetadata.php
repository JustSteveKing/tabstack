<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Responses;

final readonly class ExtractMarkdownMetadata
{
    /**
     * @param string|null $author Author information from HTML metadata
     * @param string|null $createdAt Document creation date (ISO 8601)
     * @param string|null $creator Creator application (e.g., "Microsoft Word")
     * @param string|null $description Page description from Open Graph or HTML
     * @param string|null $image Featured image URL from Open Graph
     * @param list<string>|null $keywords PDF keywords as array
     * @param string|null $modifiedAt Document modification date (ISO 8601)
     * @param int|null $pageCount Number of pages (PDF documents)
     * @param string|null $pdfVersion PDF version (e.g., "1.5")
     * @param string|null $producer PDF producer software (e.g., "Adobe PDF Library")
     * @param string|null $publisher Publisher information from Open Graph
     * @param string|null $siteName Site name from Open Graph
     * @param string|null $subject PDF-specific metadata fields (populated for PDF documents) PDF subject or summary
     * @param string|null $title Page title from Open Graph or HTML
     * @param string|null $type Content type from Open Graph (e.g., article, website)
     * @param string|null $url Canonical URL from Open Graph
     */
    public function __construct(
        public ?string $author = null,
        public ?string $createdAt = null,
        public ?string $creator = null,
        public ?string $description = null,
        public ?string $image = null,
        public ?array $keywords = null,
        public ?string $modifiedAt = null,
        public ?int $pageCount = null,
        public ?string $pdfVersion = null,
        public ?string $producer = null,
        public ?string $publisher = null,
        public ?string $siteName = null,
        public ?string $subject = null,
        public ?string $title = null,
        public ?string $type = null,
        public ?string $url = null,
    ) {}

    /**
     * @param array<mixed, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            author: is_string($data['author'] ?? null) ? $data['author'] : null,
            createdAt: is_string($data['created_at'] ?? null) ? $data['created_at'] : null,
            creator: is_string($data['creator'] ?? null) ? $data['creator'] : null,
            description: is_string($data['description'] ?? null) ? $data['description'] : null,
            image: is_string($data['image'] ?? null) ? $data['image'] : null,
            keywords: is_array($data['keywords'] ?? null)
                ? array_values(array_filter($data['keywords'], is_string(...)))
                : null,
            modifiedAt: is_string($data['modified_at'] ?? null) ? $data['modified_at'] : null,
            pageCount: is_int($data['page_count'] ?? null) ? $data['page_count'] : null,
            pdfVersion: is_string($data['pdf_version'] ?? null) ? $data['pdf_version'] : null,
            producer: is_string($data['producer'] ?? null) ? $data['producer'] : null,
            publisher: is_string($data['publisher'] ?? null) ? $data['publisher'] : null,
            siteName: is_string($data['site_name'] ?? null) ? $data['site_name'] : null,
            subject: is_string($data['subject'] ?? null) ? $data['subject'] : null,
            title: is_string($data['title'] ?? null) ? $data['title'] : null,
            type: is_string($data['type'] ?? null) ? $data['type'] : null,
            url: is_string($data['url'] ?? null) ? $data['url'] : null,
        );
    }
}
