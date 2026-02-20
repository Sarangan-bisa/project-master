<?php
session_start();
include '../koneksi/koneksi.php';
include '../inc/functions.php';
check_login('admin');
include '../inc/dataadmin.php';

require_once '../assets/PhpWord/Autoloader.php';
\PhpOffice\PhpWord\Autoloader::register();

use PhpOffice\PhpWord\IOFactory;

/* ===========================================================
   HELPER UNTUK GAMBAR
   =========================================================== */
function loadImageFromDocx($imageObj, $zip)
{
    $imgName = $imageObj->getSource();
    $data = $zip->getFromName('word/media/' . basename($imgName));

    if (!$data) return '';

    $ext = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));
    $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg'
          : ($ext === 'gif' ? 'image/gif'
          : ($ext === 'bmp' ? 'image/bmp' : 'image/png'));

    return '<br><img src="data:' . $mime . ';base64,' . base64_encode($data) . '" style="max-width:400px;"><br>';
}


/* ===========================================================
   PARSER KONTEN CELL WORD (FINAL FIXED)
   =========================================================== */
function extractCellContent($cell, $zip)
{
    $content = '';

    foreach ($cell->getElements() as $el) {

        /* ===============================
           TEXT RUN (gabungan teks + style)
        ================================ */
        if ($el instanceof \PhpOffice\PhpWord\Element\TextRun) {

            foreach ($el->getElements() as $child) {

                // ENTER dalam paragraf
                if ($child instanceof \PhpOffice\PhpWord\Element\TextBreak) {
                    $content .= "<br>";
                    continue;
                }

                // TEXT dalam TextRun
                if ($child instanceof \PhpOffice\PhpWord\Element\Text) {

                    $txt = nl2br($child->getText());
                    $txt = htmlspecialchars($txt);

                    // Style (bold/italic/underline)
                    $style = $child->getFontStyle();
                    if ($style) {
                        if ($style->isBold())      $txt = "<b>$txt</b>";
                        if ($style->isItalic())    $txt = "<i>$txt</i>";
                        if ($style->getUnderline() && $style->getUnderline() !== 'none')
                            $txt = "<u>$txt</u>";
                    }

                    $content .= $txt;
                    continue;
                }

                // GAMBAR dalam TextRun
                if ($child instanceof \PhpOffice\PhpWord\Element\Image) {
                    $content .= loadImageFromDocx($child, $zip);
                    continue;
                }
            }
        }

        /* ===============================
           TEXT BREAK langsung
        ================================ */
        elseif ($el instanceof \PhpOffice\PhpWord\Element\TextBreak) {
            $content .= "<br>";
        }

        /* ===============================
           LIST / BULLET / NUMBERING
        ================================ */
        elseif ($el instanceof \PhpOffice\PhpWord\Element\ListItem) {

            $txt = nl2br($el->getText());
            $txt = htmlspecialchars($txt);

            $style = $el->getFontStyle();
            if ($style) {
                if ($style->isBold())   $txt = "<b>$txt</b>";
                if ($style->isItalic()) $txt = "<i>$txt</i>";
                if ($style->getUnderline() && $style->getUnderline() !== 'none')
                    $txt = "<u>$txt</u>";
            }

            $tag = ($el->getStyle()->getListType() == \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER)
                ? "ol" : "ul";

            $content .= "<$tag><li>$txt</li></$tag>";
        }

        /* ===============================
           GAMBAR langsung dalam cell
        ================================ */
        elseif ($el instanceof \PhpOffice\PhpWord\Element\Image) {
            $content .= loadImageFromDocx($el, $zip);
        }

        /* ===============================
           TEXT biasa
        ================================ */
        elseif ($el instanceof \PhpOffice\PhpWord\Element\Text) {

            $txt = nl2br($el->getText());
            $txt = htmlspecialchars($txt);

            $content .= $txt;
        }

        /* ===============================
           ELEMEN selain itu - diabaikan
        ================================ */
        else {
            // skip
        }
    }

    return trim($content);
}


/* ===========================================================
   PROSES IMPORT WORD
   =========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_word'])) {

    $file_name = $_FILES['file_word']['name'];
    $tmp_file  = $_FILES['file_word']['tmp_name'];
    $form_kode_soal = trim($_POST['kode_soal'] ?? '');

    /* Validasi file */
    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    if ($ext !== 'docx') {
        $_SESSION['import_error'] = "File harus .docx";
        header("Location: daftar_butir_soal.php?kode_soal=$form_kode_soal");
        exit;
    }

    if (!class_exists("ZipArchive")) {
        $_SESSION['import_error'] = "PHP ZipArchive diperlukan.";
        header("Location: daftar_butir_soal.php?kode_soal=$form_kode_soal");
        exit;
    }

    try {

        $zip = new ZipArchive();
        if ($zip->open($tmp_file) !== true)
            throw new Exception("Gagal membuka DOCX");

        $phpWord = IOFactory::load($tmp_file);

        $successCount = 0;
        $failCount    = 0;
        $duplicates   = [];

        /* Baca semua table */
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {

                if (!($element instanceof \PhpOffice\PhpWord\Element\Table))
                    continue;

                $rowIndex = 0;

                foreach ($element->getRows() as $row) {

                    $rowIndex++;
                    if ($rowIndex == 1) continue; // header tabel

                    $cells = $row->getCells();
                    if (count($cells) < 10) continue;

                    /* ===========================
                       NOMOR SOAL
                       =========================== */
                    $nomer_raw = $cells[0]->getElements()[0]->getText() ?? '';
                    $nomer = trim(preg_replace('/\D+/', '', $nomer_raw));
                    $nomer_int = (int)$nomer;

                    if ($nomer === '' || strtolower($nomer) === 'nomer_soal') continue;
                    if ($nomer_int === 0 && $nomer !== '0') continue;

                    /* ===========================
                       AMBIL ISI
                       =========================== */
                    $kode_soal     = $form_kode_soal;
                    $pertanyaan    = extractCellContent($cells[1], $zip);
                    $tipe_soal     = strip_tags(trim($cells[2]->getElements()[0]->getText() ?? ''));
                    $pilihan_1     = extractCellContent($cells[3], $zip);
                    $pilihan_2     = extractCellContent($cells[4], $zip);
                    $pilihan_3     = extractCellContent($cells[5], $zip);
                    $pilihan_4     = extractCellContent($cells[6], $zip);
                    $pilihan_5     = extractCellContent($cells[7], $zip);
                    $jawaban_benar = trim($cells[8]->getElements()[0]->getText() ?? '');
                    $status_soal   = trim($cells[9]->getElements()[0]->getText() ?? '');

                    /* ===========================
                       CEK DUPLIKAT
                       =========================== */
                    $stmtC = $koneksi->prepare("SELECT id_soal FROM butir_soal WHERE kode_soal=? AND nomer_soal=?");
                    $stmtC->bind_param("si", $kode_soal, $nomer_int);
                    $stmtC->execute();
                    $resC = $stmtC->get_result();

                    if ($resC->num_rows > 0) {
                        $failCount++;
                        $duplicates[] = $nomer;
                        $stmtC->close();
                        continue;
                    }
                    $stmtC->close();

                    /* ===========================
                       INSERT KE DATABASE
                       =========================== */
                    $stmt = $koneksi->prepare("
                        INSERT INTO butir_soal
                        (nomer_soal, kode_soal, pertanyaan, tipe_soal,
                         pilihan_1, pilihan_2, pilihan_3, pilihan_4, pilihan_5,
                         jawaban_benar, status_soal, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");

                    $stmt->bind_param("issssssssss",
                        $nomer_int, $kode_soal, $pertanyaan, $tipe_soal,
                        $pilihan_1, $pilihan_2, $pilihan_3, $pilihan_4, $pilihan_5,
                        $jawaban_benar, $status_soal
                    );

                    if ($stmt->execute()) $successCount++;
                    else $failCount++;

                    $stmt->close();
                }
            }
        }

        $zip->close();

        $_SESSION['import_result'] = [
            'successCount' => $successCount,
            'failCount'    => $failCount,
            'duplicates'   => $duplicates
        ];

        header("Location: daftar_butir_soal.php?kode_soal=$form_kode_soal");
        exit;

    } catch (Exception $e) {

        $_SESSION['import_error'] = "Gagal membaca Word: " . $e->getMessage();
        header("Location: daftar_butir_soal.php?kode_soal=$form_kode_soal");
        exit;
    }
}
?>
