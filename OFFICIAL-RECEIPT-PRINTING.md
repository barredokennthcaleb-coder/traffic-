# Official Receipt (AF51) Printing

Payment receipts print **details only** on the pre-printed Accountable Form
No. 51 (AF51): payment date, payor, nature of collection for each item, each
amount, and the total. The OR number, fund and account code stay on the
pre-printed form. The Print Receipt and Next Violator buttons are screen-only.

## Settings

All calibration values live in `app/Config/ReceiptPrint.php` and are in
millimetres measured from the top-left corner of the sheet.

| Config property | Plan flag | Meaning | Default |
| --- | --- | --- | --- |
| `$paperW` | `--paper-w` | Actual AF51 sheet width | `210.0` |
| `$paperH` | `--paper-h` | Actual AF51 sheet height | `297.0` |
| `$dateY` | `--date-y` | Top of the DATE value | `59.0` |
| `$payorY` | `--payor-y` | Top of the PAYOR value | `78.0` |
| `$rowY` | `--row-y` | Top of the first collection row | `102.0` |
| `$totalY` | `--total-y` | Top of the TOTAL amount | `167.0` |
| `$amtX` | `--amt-x` | Left edge of the AMOUNT and TOTAL values | `155.5` |
| `$rowGap` | | Vertical space between collection rows | `9.26` |
| `$dateX`, `$dateW` | | DATE value left edge and line width | `54.0`, `45.0` |
| `$payorX`, `$payorW` | | PAYOR value left edge and line width | `34.0`, `112.0` |
| `$natureX`, `$natureW` | | NATURE OF COLLECTION column left edge and width | `13.5`, `90.0` |

The defaults are the old A4 form reproduction's coordinates for calibrating on
plain paper; measure the actual AF51 paper before rollout and update them.

### Settings record for maintenance

- Printer: ______________________
- Measured AF51 paper size (mm): ______ x ______
- Final offsets (mm): dateY = ____, payorY = ____, rowY = ____, totalY = ____,
  amtX = ____, rowGap = ____
- Calibrated by / date: ______________________

Re-enter these values if the printer is replaced.

## Calibrating on the form

1. Open a paid receipt in the Cashier (`?print=1` opens the print layout) and
   print one copy on plain paper at 100% / Actual size, with the browser's
   headers and footers turned off.
2. Lay the plain-paper print over a real AF51 against a light.
3. Adjust the millimetre values in `app/Config/ReceiptPrint.php` until the date,
   payor, every collection line and its amount, and the total sit on their
   lines.
4. Repeat until aligned, then record the final values above and print one trial
   batch on actual forms for the treasurer's staff to check.

## Behaviour checked

- One line per collection item; the total is computed from all items.
- Long payor names and long violation descriptions are clipped to their line
  with an ellipsis so they never run into the next column or row.
- More items than fit at the calibrated `rowGap` tighten the row spacing to
  stay above the TOTAL line.
- Reprints use the stored payment date, payor, items and amounts only, so the
  same record always prints identically.
