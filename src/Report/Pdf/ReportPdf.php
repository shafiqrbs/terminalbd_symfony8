<?php

namespace App\Report\Pdf;

use Knp\Snappy\Pdf;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Turns a report, as the browser shows it, into a PDF (POST /report-pdf).
 *
 * The HTML comes from the browser, so it is cut down to tables and text before
 * wkhtmltopdf sees it: no scripts, styles, images, links, forms or inline
 * style, and only class/colspan/rowspan/align attributes. wkhtmltopdf also
 * runs with JavaScript and local file access off, so a crafted request cannot
 * read files or call other hosts. The look comes from report-pdf.css on the
 * server.
 */
final class ReportPdf
{
    public const MAX_HTML_BYTES = 8 * 1024 * 1024;

    /** tags kept as they are */
    private const KEEP = [
        'div', 'p', 'span', 'strong', 'b', 'em', 'i', 'u', 'small', 'sup', 'sub', 'br', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'label', 'section', 'article', 'header', 'footer',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'address', 'center',
    ];

    /** tags removed with everything inside them */
    private const DROP = [
        'script', 'style', 'link', 'meta', 'base', 'title', 'head', 'iframe', 'frame', 'frameset',
        'object', 'embed', 'applet', 'img', 'picture', 'source', 'svg', 'math', 'video', 'audio',
        'canvas', 'form', 'input', 'select', 'textarea', 'button', 'option', 'template', 'noscript',
    ];

    private const ATTRIBUTES = ['class', 'colspan', 'rowspan', 'align'];

    public function __construct(#[Autowire('%kernel.project_dir%')] private readonly string $projectDir)
    {
    }

    public function render(string $html, string $title, bool $landscape, ?string $printedAt = null): string
    {
        $document = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($title) . '</title>'
            . '<style>' . file_get_contents($this->projectDir . '/public/assets/print/css/report-pdf.css') . '</style>'
            . '</head><body>' . $this->sanitize($html) . '</body></html>';

        $pdf = new Pdf($this->binary());
        $pdf->setTimeout(120);

        return $pdf->getOutputFromHtml($document, [
            'encoding' => 'utf-8',
            'page-size' => 'A4',
            'orientation' => $landscape ? 'Landscape' : 'Portrait',
            'margin-top' => '10mm',
            'margin-bottom' => '12mm',
            'margin-left' => '8mm',
            'margin-right' => '8mm',
            'disable-javascript' => true,
            'disable-local-file-access' => true,
            'disable-external-links' => true,
            'disable-internal-links' => true,
            'print-media-type' => true,
            'footer-font-size' => 7,
            'footer-left' => 'Printed ' . ($printedAt ?? date('d-m-Y H:i')),
            'footer-right' => 'Page [page] of [topage]',
        ]);
    }

    /**
     * Keeps tables and text only (see the class comment).
     */
    public function sanitize(string $html): string
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="tb-report-root">' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('tb-report-root');
        if (null === $root) {
            return '';
        }
        $this->clean($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    private function clean(\DOMNode $node): void
    {
        // iterate over a copy: the loop removes and unwraps nodes
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction || $child instanceof \DOMCdataSection) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }
            $this->clean($child);
            if (!in_array($tag, self::KEEP, true)) {
                // unknown or unsafe tag (a, font, …): keep its text, drop the tag
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = $attribute->value;
                $keep = in_array($name, self::ATTRIBUTES, true)
                    && match ($name) {
                        'colspan', 'rowspan' => ctype_digit($value) && (int) $value <= 100,
                        'align' => in_array(strtolower($value), ['left', 'right', 'center'], true),
                        default => (bool) preg_match('/^[\w\s-]{0,200}$/', $value),
                    };
                if (!$keep) {
                    $child->removeAttribute($attribute->name);
                }
            }
        }
    }

    /**
     * WKHTMLTOPDF_BINARY wins; otherwise the server's xvfb wrapper (as the
     * existing PDF actions use), otherwise a local wkhtmltopdf.
     */
    private function binary(): string
    {
        $configured = $_SERVER['WKHTMLTOPDF_BINARY'] ?? $_ENV['WKHTMLTOPDF_BINARY'] ?? '';
        if ('' !== $configured) {
            return $configured;
        }
        if (is_executable('/usr/bin/xvfb-run') && is_executable('/usr/bin/wkhtmltopdf')) {
            return 'xvfb-run --server-args="-screen 0, 1280x1024x24" /usr/bin/wkhtmltopdf --use-xserver';
        }
        foreach (['/usr/local/bin/wkhtmltopdf', '/usr/bin/wkhtmltopdf', '/opt/homebrew/bin/wkhtmltopdf'] as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        return 'wkhtmltopdf';
    }
}
