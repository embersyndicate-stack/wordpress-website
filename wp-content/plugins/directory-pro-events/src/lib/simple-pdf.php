<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

class DPRO_Simple_PDF
{
    private float $pageWidth;
    private float $pageHeight;
    private array $pages = [];
    private int $currentPage = -1;
    private array $fontsUsed = [];
    private array $fontMap = [
        'helvetica' => 'Helvetica',
        'helvetica-bold' => 'Helvetica-Bold',
        'helvetica-oblique' => 'Helvetica-Oblique',
        'helvetica-boldoblique' => 'Helvetica-BoldOblique'
    ];
    private string $currentFont = 'helvetica';
    private float $currentFontSize = 12.0;
    private string $currentTextColor = '0 0 0 rg';
    private string $currentFillColor = '0 0 0 rg';
    private array $images = [];

    public function __construct(string $orientation = 'L', string $size = 'A5')
    {
        [$w, $h] = $this->resolvePageSize($size);
        if (strtoupper($orientation) === 'P') {
            $this->pageWidth = $w;
            $this->pageHeight = $h;
        } else {
            $this->pageWidth = $h;
            $this->pageHeight = $w;
        }
        $this->fontsUsed[$this->currentFont] = 1;
    }

    private function resolvePageSize(string $size): array
    {
        $size = strtoupper($size);
        $map = [
            'A4' => [595.28, 841.89],
            'A5' => [420.94, 595.28],
            'LETTER' => [612.0, 792.0],
        ];
        return $map[$size] ?? $map['A4'];
    }

    private function ensurePage(): void
    {
        if ($this->currentPage === -1) {
            $this->addPage();
        }
    }

    public function addPage(): void
    {
        $this->pages[] = [
            'content' => '',
            'images' => []
        ];
        $this->currentPage = count($this->pages) - 1;
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $text);
    }

    private function mmToPt(float $value): float
    {
        return $value * 72.0 / 25.4;
    }

    public function setFont(string $family, float $size, string $style = ''): void
    {
        $family = strtolower($family);
        $style = strtolower($style);
        $key = $family;
        if ($style) {
            $key .= '-' . $style;
        }
        if (!isset($this->fontMap[$key])) {
            $key = 'helvetica';
        }
        if (!isset($this->fontsUsed[$key])) {
            $this->fontsUsed[$key] = count($this->fontsUsed) + 1;
        }
        $this->currentFont = $key;
        $this->currentFontSize = max(6.0, $size);
    }

    public function setTextColor(int $r, int $g, int $b): void
    {
        $this->currentTextColor = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
    }

    public function setFillColor(int $r, int $g, int $b): void
    {
        $this->currentFillColor = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
    }

    public function drawRect(float $xMm, float $yMm, float $wMm, float $hMm, bool $fill = true, bool $stroke = false, ?array $strokeColor = null): void
    {
        $this->ensurePage();
        $x = $this->mmToPt($xMm);
        $y = $this->pageHeight - $this->mmToPt($yMm) - $this->mmToPt($hMm);
        $w = $this->mmToPt($wMm);
        $h = $this->mmToPt($hMm);
        $commands = "q\n";
        if ($stroke && $strokeColor) {
            $commands .= sprintf('%.3f %.3f %.3f RG\n', $strokeColor[0] / 255, $strokeColor[1] / 255, $strokeColor[2] / 255);
        }
        if ($fill) {
            $commands .= $this->currentFillColor . "\n";
        }
        $style = $fill ? ($stroke ? 'B' : 'f') : 'S';
        $commands .= sprintf('%.2F %.2F %.2F %.2F re %s\n', $x, $y, $w, $h, $style);
        $commands .= "Q\n";
        $this->pages[$this->currentPage]['content'] .= $commands;
    }

    private function ensureFontRef(string $key): string
    {
        if (!isset($this->fontsUsed[$key])) {
            $this->fontsUsed[$key] = count($this->fontsUsed) + 1;
        }
        return 'F' . $this->fontsUsed[$key];
    }

    private function estimateTextWidth(string $text): float
    {
        $length = strlen($text);
        return $this->currentFontSize * 0.52 * $length;
    }

    public function drawText(float $xMm, float $yMm, string $text, string $align = 'left'): void
    {
        $this->ensurePage();
        $fontRef = $this->ensureFontRef($this->currentFont);
        $text = $this->escape($text);
        $size = $this->currentFontSize;
        $x = $this->mmToPt($xMm);
        $y = $this->pageHeight - $this->mmToPt($yMm);
        if ($align === 'center') {
            $x -= $this->estimateTextWidth($text) / 2;
        } elseif ($align === 'right') {
            $x -= $this->estimateTextWidth($text);
        }
        $commands = "q\n";
        $commands .= $this->currentTextColor . "\n";
        $commands .= sprintf('/%s %.2F Tf\n', $fontRef, $size);
        $commands .= sprintf('1 0 0 1 %.2F %.2F Tm\n', $x, $y);
        $commands .= sprintf('(%s) Tj\n', $text);
        $commands .= "Q\n";
        $this->pages[$this->currentPage]['content'] .= $commands;
    }

    public function drawParagraph(float $xMm, float $yMm, float $widthMm, string $text, float $lineHeightMm = 6.0): void
    {
        $lines = preg_split('/\r?\n/', $text);
        $offset = 0.0;
        foreach ($lines as $line) {
            $this->drawText($xMm, $yMm + $offset, $line);
            $offset += $lineHeightMm;
        }
    }

    private function prepareImage(string $path): ?array
    {
        $real = realpath($path);
        if (!$real || !is_readable($real)) {
            return null;
        }
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return null;
        }
        $key = md5($real . '|' . filemtime($real));
        if (!isset($this->images[$key])) {
            $raw = file_get_contents($real);
            if ($raw === false) {
                return null;
            }
            $resource = @imagecreatefromstring($raw);
            if (!$resource) {
                return null;
            }
            $width = imagesx($resource);
            $height = imagesy($resource);
            ob_start();
            imagejpeg($resource, null, 92);
            $jpeg = ob_get_clean();
            imagedestroy($resource);
            if ($jpeg === false) {
                return null;
            }
            $name = 'Im' . (count($this->images) + 1);
            $this->images[$key] = [
                'name' => $name,
                'width' => $width,
                'height' => $height,
                'data' => $jpeg,
            ];
        }
        return $this->images[$key];
    }

    public function drawImage(string $path, float $xMm, float $yMm, float $wMm, float $hMm): void
    {
        $this->ensurePage();
        $info = $this->prepareImage($path);
        if (!$info) {
            return;
        }
        $x = $this->mmToPt($xMm);
        $y = $this->pageHeight - $this->mmToPt($yMm) - $this->mmToPt($hMm);
        $w = $this->mmToPt($wMm);
        $h = $this->mmToPt($hMm);
        $commands = "q\n";
        $commands .= sprintf('%.2F 0 0 %.2F %.2F %.2F cm\n', $w, $h, $x, $y);
        $commands .= sprintf('/%s Do\n', $info['name']);
        $commands .= "Q\n";
        $this->pages[$this->currentPage]['content'] .= $commands;
        $this->pages[$this->currentPage]['images'][$info['name']] = true;
    }

    public function output(string $dest = 'S', string $name = 'document.pdf')
    {
        $this->ensurePage();
        $objects = [];
        $catalogIndex = $this->reserveObject($objects);
        $pagesIndex = $this->reserveObject($objects);

        $fontEntries = [];
        foreach ($this->fontsUsed as $key => $index) {
            $base = $this->fontMap[$key] ?? 'Helvetica';
            $content = sprintf('<< /Type /Font /Subtype /Type1 /BaseFont /%s >>', $base);
            $objNum = $this->addPlainObject($objects, $content);
            $fontEntries[$key] = ['ref' => 'F' . $index, 'obj' => $objNum];
        }

        $imageEntries = [];
        foreach ($this->images as $info) {
            $dict = sprintf('<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>', $info['width'], $info['height'], strlen($info['data']));
            $objNum = $this->addStreamObject($objects, $dict, $info['data']);
            $imageEntries[$info['name']] = $objNum;
        }

        $pageObjects = [];
        foreach ($this->pages as $page) {
            $content = $page['content'];
            $contentObj = $this->addStreamObject($objects, '<< >>', $content);
            $fontResParts = [];
            foreach ($fontEntries as $font) {
                $fontResParts[] = sprintf('/%s %d 0 R', $font['ref'], $font['obj']);
            }
            $fontRes = '/Font << ' . implode(' ', $fontResParts) . ' >>';
            $imageResParts = [];
            foreach ($page['images'] as $name => $_) {
                if (isset($imageEntries[$name])) {
                    $imageResParts[] = sprintf('/%s %d 0 R', $name, $imageEntries[$name]);
                }
            }
            $imageRes = $imageResParts ? ' /XObject << ' . implode(' ', $imageResParts) . ' >>' : '';
            $resources = '<< ' . $fontRes . $imageRes . ' /ProcSet [/PDF /Text /ImageB /ImageC /ImageI] >>';
            $pageDict = sprintf('<< /Type /Page /Parent %d 0 R /Resources %s /MediaBox [0 0 %.2F %.2F] /Contents %d 0 R >>', $pagesIndex, $resources, $this->pageWidth, $this->pageHeight, $contentObj);
            $pageObj = $this->addPlainObject($objects, $pageDict);
            $pageObjects[] = $pageObj;
        }

        $kids = implode(' ', array_map(static fn($n) => $n . ' 0 R', $pageObjects));
        $objects[$pagesIndex - 1]['content'] = sprintf('<< /Type /Pages /Count %d /Kids [%s] >>', count($pageObjects), $kids);
        $objects[$catalogIndex - 1]['content'] = sprintf('<< /Type /Catalog /Pages %d 0 R >>', $pagesIndex);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $idx => $object) {
            $objNum = $idx + 1;
            $offsets[$objNum] = strlen($pdf);
            $pdf .= $objNum . " 0 obj\n";
            if ($object['type'] === 'plain') {
                $pdf .= $object['content'] . "\n";
            } else {
                $dict = $object['dict'];
                if (strpos($dict, '/Length') === false) {
                    $dict = rtrim(substr($dict, 0, -2)) . ' /Length ' . strlen($object['stream']) . ' >>';
                }
                $pdf .= $dict . "\nstream\n" . $object['stream'] . "\nendstream\n";
            }
            $pdf .= "endobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= 'xref' . "\n";
        $pdf .= '0 ' . (count($objects) + 1) . "\n";
        $pdf .= '0000000000 65535 f ' . "\n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }
        $pdf .= 'trailer' . "\n";
        $pdf .= sprintf('<< /Size %d /Root %d 0 R >>', count($objects) + 1, $catalogIndex) . "\n";
        $pdf .= 'startxref' . "\n" . $xrefPos . "\n";
        $pdf .= '%%EOF';

        if ($dest === 'S') {
            return $pdf;
        }
        if ($dest === 'I') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($name) . '"');
            echo $pdf;
            return null;
        }
        if ($dest === 'D') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . basename($name) . '"');
            echo $pdf;
            return null;
        }
        file_put_contents($name, $pdf);
        return null;
    }

    private function reserveObject(array &$objects): int
    {
        $objects[] = ['type' => 'plain', 'content' => ''];
        return count($objects);
    }

    private function addPlainObject(array &$objects, string $content): int
    {
        $objects[] = ['type' => 'plain', 'content' => $content];
        return count($objects);
    }

    private function addStreamObject(array &$objects, string $dict, string $stream): int
    {
        $objects[] = ['type' => 'stream', 'dict' => $dict, 'stream' => $stream];
        return count($objects);
    }
}
