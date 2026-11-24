<?php

namespace App\Services\Qr;

use App\Models\ReviewCampaign;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

/** QR images always encode the permanent campaign URL — never expiry dates or tenant data. */
class QrCodeService
{
    public function png(ReviewCampaign $campaign, int $size = 1000): string
    {
        return $this->build($campaign->publicUrl(), new PngWriter, $size);
    }

    public function svg(ReviewCampaign $campaign, int $size = 1000): string
    {
        return $this->build($campaign->publicUrl(), new SvgWriter, $size);
    }

    public function dataUri(ReviewCampaign $campaign, int $size = 600): string
    {
        return 'data:image/png;base64,'.base64_encode($this->png($campaign, $size));
    }

    /** A4 poster PDF for display at the counter. */
    public function posterPdf(ReviewCampaign $campaign): string
    {
        return Pdf::loadView('pdf.qr-poster', ['campaign' => $campaign, 'qr' => $this->dataUri($campaign, 800)])
            ->setPaper('a4')->output();
    }

    /** Print-ready 4×6 inch artwork (same template used for the acrylic stand). */
    public function printArtworkPdf(ReviewCampaign $campaign, array $snapshot = []): string
    {
        return Pdf::loadView('pdf.stand-artwork', ['campaign' => $campaign, 'qr' => $this->dataUri($campaign, 900), 'snapshot' => $snapshot])
            ->setPaper([0, 0, 288, 432])->output(); // 4in × 6in at 72pt/in
    }

    private function build(string $data, $writer, int $size): string
    {
        return Builder::create()
            ->writer($writer)
            ->data($data)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::High)
            ->size($size)
            ->margin(20)
            ->roundBlockSizeMode(RoundBlockSizeMode::Margin)
            ->build()
            ->getString();
    }
}
