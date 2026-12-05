<?php

namespace App\Report\Controller;

use App\Report\Pdf\ReportPdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * PDF button of every report (public/assets/js/report-export.js): the browser
 * posts the report as it is on screen, including filters and AJAX-loaded
 * tables, and gets a PDF back. ReportPdf strips the HTML to tables and text.
 */
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
class ReportPdfController extends AbstractController
{
    #[Route('/report-pdf', name: 'report_pdf', methods: ['POST'])]
    public function pdfAction(Request $request, ReportPdf $reportPdf): Response
    {
        if (!$this->isCsrfTokenValid('report_pdf', (string) $request->request->get('_token'))) {
            return new Response('The page expired. Reload it and try again.', Response::HTTP_FORBIDDEN);
        }
        $html = (string) $request->request->get('html', '');
        if ('' === trim($html)) {
            return new Response('Nothing to export.', Response::HTTP_BAD_REQUEST);
        }
        if (strlen($html) > ReportPdf::MAX_HTML_BYTES) {
            return new Response('This report is too large for a PDF. Narrow the dates or filters and try again.', Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        $title = trim(preg_replace('/\s+/', ' ', (string) $request->request->get('title', 'Report')));
        $title = mb_substr('' === $title ? 'Report' : $title, 0, 120);
        // the browser's local time: the app itself runs in UTC
        $printedAt = (string) $request->request->get('printedAt', '');
        $printedAt = preg_match('/^\d{2}-\d{2}-\d{4} \d{2}:\d{2}$/', $printedAt) ? $printedAt : null;
        $pdf = $reportPdf->render($html, $title, 'landscape' === $request->request->get('orientation'), $printedAt);

        $slug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-') ?: 'report';
        $fileName = substr($slug, 0, 80) . '-' . date('Y-m-d') . '.pdf';

        return new Response($pdf, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fileName),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
