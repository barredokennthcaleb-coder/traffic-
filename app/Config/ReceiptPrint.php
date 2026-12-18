<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Calibration for details-only Official Receipts printed on pre-printed
 * Accountable Form No. 51 (AF51) paper.
 *
 * Every measurement is in millimetres from the top-left corner of the sheet.
 * Calibrate with plain-paper test prints laid over a real AF51; see
 * OFFICIAL-RECEIPT-PRINTING.md for the procedure and the settings record.
 */
class ReceiptPrint extends BaseConfig
{
    /** AF51 sheet width in mm (--paper-w). Measure the actual form. */
    public float $paperW = 210.0;

    /** AF51 sheet height in mm (--paper-h). */
    public float $paperH = 297.0;

    /** DATE value position and width. */
    public float $dateX = 54.0;
    public float $dateY = 59.0; // --date-y
    public float $dateW = 45.0;

    /** PAYOR value position and width. */
    public float $payorX = 34.0;
    public float $payorY = 78.0; // --payor-y
    public float $payorW = 112.0;

    /** NATURE OF COLLECTION column position and width. */
    public float $natureX = 13.5;
    public float $natureW = 90.0;

    /** First collection row top (--row-y) and spacing between rows. */
    public float $rowY = 102.0;
    public float $rowGap = 9.26;

    /** AMOUNT column left edge (--amt-x) and TOTAL line top (--total-y). */
    public float $amtX = 155.5;
    public float $totalY = 167.0;
}
