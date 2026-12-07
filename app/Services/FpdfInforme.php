<?php

namespace App\Services;

class FpdfInforme extends \FPDF
{
    public string $anioLema = '"Año de la Universalización de la Salud"';

    public function drawSeparatorLine(float $extraTopGap = 1.0): void
    {
        $y = $this->GetY() + $extraTopGap;
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.6);
        $this->Line($this->lMargin, $y, $this->GetPageWidth() - $this->rMargin, $y);
        $this->SetY($y + 2.5);
    }

    private function e(string $s): string
    {
        return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    }

    public function Header(): void
    {
        $pw    = $this->GetPageWidth() - 20; // ancho entre márgenes laterales de 10
        $logoH = 22;

        // ── Logo izquierdo (UNSM) ────────────────────────────────────────────
        $unsm = public_path('img/logo_unsm.png');
        if (file_exists($unsm)) {
            $this->Image($unsm, 20, 5, 0, $logoH); // alto fijo, ancho auto
        }

        // ── Logo derecho (CTI) ───────────────────────────────────────────────
        $cti = public_path('img/logo_cti.png');
        if (file_exists($cti)) {
            $this->Image($cti, $this->GetPageWidth() - 18 - $logoH, 5, 0, $logoH);
        }

        // ── Texto central ────────────────────────────────────────────────────
        // Zona libre entre logos: empieza después del logo UNSM (~24mm) y antes del CTI (~24mm al revés)
        $cx = 35;
        $cw = $this->GetPageWidth() - $cx - 34;

        // Universidad (grande, azul oscuro, negrita)
        $this->SetFont('Helvetica', 'B', 16);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($cx, 7);
        $this->Cell($cw, 6, $this->e('UNIVERSIDAD NACIONAL DE SAN MARTÍN'), 0, 2, 'C');

        // Facultad (mediana, azul oscuro)
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($cx);
        $this->Cell($cw, 5, $this->e('FACULTAD DE INGENIERÍA DE SISTEMAS E INFORMÁTICA'), 0, 2, 'C');

        // Centro (mediana, azul oscuro)
        $this->SetFont('Helvetica', 'B', 12);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($cx);
        $this->Cell($cw, 5, $this->e('CENTRO EN TECNOLOGÍAS DE INFORMACIÓN'), 0, 2, 'C');

        // ── Lema del año (centrado, debajo de los logos) ─────────────────────
        $this->SetXY(10, 28.5);
        $this->SetFont('Helvetica', '', 12);
        $this->SetTextColor(50, 50, 50);
        $this->Cell($pw, 5, $this->e($this->anioLema), 0, 1, 'C');

        // ── Línea separadora ─────────────────────────────────────────────────
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $y1 = $this->GetY() + 0.5;
        $this->Line(20, $y1, $this->GetPageWidth() -18, $y1);

        $this->SetY($y1 + 5);
    }

    public function Footer(): void
    {
        $pw  = $this->GetPageWidth() - 20;
        $lw  = $pw * 0.55;          // ancho columna izquierda
        $rw  = $pw * 0.45;          // ancho columna derecha
        $rx  = 10 + $lw;            // X de inicio columna derecha
        $rh  = 3.8;                 // alto de cada fila de texto

        $this->SetY(-16);
        $lineY = $this->GetY();

        // Línea superior del footer
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line(10, $lineY, $this->GetPageWidth() - 10, $lineY);

        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(60, 60, 60);

        $r1 = $lineY + 1.8; // Y primera fila de texto
        $r2 = $r1 + $rh;    // Y segunda fila de texto

        // Columna izquierda — fila 1
        $this->SetXY(10, $r1);
        $this->Cell($lw, $rh, $this->e('Jr: Orellana # 575 – Complejo Universitario'), 0, 0, 'L');

        // Columna derecha — fila 1
        $this->SetXY($rx, $r1);
        $this->Cell($rw, $rh, $this->e('ctiunsm@unsm.edu.pe'), 0, 0, 'R');

        // Columna izquierda — fila 2
        $this->SetXY(10, $r2);
        $this->Cell($lw, $rh, $this->e('Celular: 942 123 456'), 0, 0, 'L');

        // Columna derecha — fila 2
        $this->SetXY($rx, $r2);
        $this->Cell($rw, $rh, $this->e('www.ctiunsm.com'), 0, 0, 'R');
    }
}
