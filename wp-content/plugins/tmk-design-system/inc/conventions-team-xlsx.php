<?php
/**
 * Cartella di lavoro Office Open XML generata dal codice (nessun servizio esterno, nessun file condiviso).
 *
 * 1.25.0 — piu' fogli: ogni foglio e' un array con `name`, `fields` (chiave => intestazione), `rows` e,
 * facoltativo, `hidden`. Il primo foglio e' quello che si apre. Un foglio nascosto resta nel file ma non
 * compare nelle schede di Excel (si recupera solo con "Mostra"): e' lo storico delle rifiutate.
 * I valori sono sempre stringhe inline, mai formule: un'azienda non puo' iniettare calcoli nel file.
 */
defined( 'ABSPATH' ) || exit;

/** A, B, ... Z, AA, AB (indice da 0). */
function tmk_conv_xlsx_col( $index ) {
	$name = '';
	for ( $n = (int) $index + 1; $n > 0; $n = intdiv( $n - 1, 26 ) ) {
		$name = chr( 65 + ( $n - 1 ) % 26 ) . $name;
	}
	return $name;
}

/** Nome foglio ammesso da Excel: max 31 caratteri, niente : \ / ? * [ ]. */
function tmk_conv_xlsx_sheet_name( $name, $fallback ) {
	$name = trim( preg_replace( '/[:\\\\\/?*\[\]]+/u', ' ', (string) $name ) );
	$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 31 ) : substr( $name, 0, 31 );
	return '' === $name ? $fallback : $name;
}

/** XML di un foglio: intestazione fissa (riga 1 bloccata e con filtro) e righe di dati. */
function tmk_conv_xlsx_sheet_xml( array $fields, array $rows ) {
	$sheet_ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
	$cols     = count( $fields );
	$last     = tmk_conv_xlsx_col( max( 0, $cols - 1 ) );
	$xml      = '<worksheet xmlns="' . $sheet_ns . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/><cols><col min="1" max="' . $cols . '" width="26" customWidth="1"/></cols><sheetData>';
	array_unshift( $rows, $fields );
	foreach ( $rows as $i => $row ) {
		$n    = $i + 1;
		$xml .= '<row r="' . $n . '">';
		$j    = 0;
		foreach ( $fields as $key => $label ) {
			$value = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) ( $row[ $key ] ?? '' ) );
			$style = 0 === $i ? ' s="1"' : '';
			$xml  .= '<c r="' . tmk_conv_xlsx_col( $j++ ) . $n . '"' . $style . ' t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars( $value, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8' ) . '</t></is></c>';
		}
		$xml .= '</row>';
	}
	return $xml . '</sheetData><autoFilter ref="A1:' . $last . count( $rows ) . '"/></worksheet>';
}

/**
 * Costruisce il file e restituisce il percorso temporaneo (da cancellare dopo l'uso).
 *
 * @param array<int,array{name:string,fields:array<string,string>,rows:array<int,array>,hidden?:bool}> $sheets
 * @return string
 */
function tmk_conv_team_xlsx_build( array $sheets ) {
	$sheets = array_values( $sheets );
	if ( ! $sheets ) {
		throw new RuntimeException( 'Nessun foglio.' );
	}
	$tmp = tempnam( sys_get_temp_dir(), 'tmk-xlsx-' );
	if ( false === $tmp ) {
		throw new RuntimeException( 'File temporaneo non disponibile.' );
	}
	try {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
			throw new RuntimeException( 'Archivio non creato.' );
		}
		$ox       = 'http://schemas.openxmlformats.org/';
		$sheet_ns = $ox . 'spreadsheetml/2006/main';
		$rel_ns   = $ox . 'officeDocument/2006/relationships';
		$ct       = '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
		$wb_rels  = '';
		$wb_sheets = '';
		$parts    = array();
		$used     = array();
		foreach ( $sheets as $i => $sheet ) {
			$n    = $i + 1;
			$name = tmk_conv_xlsx_sheet_name( $sheet['name'] ?? '', 'Foglio ' . $n );
			while ( in_array( strtolower( $name ), $used, true ) ) { // Excel rifiuta due fogli con lo stesso nome
				$name = tmk_conv_xlsx_sheet_name( $name . ' ' . $n, 'Foglio ' . $n );
			}
			$used[]     = strtolower( $name );
			$ct        .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
			$wb_rels   .= '<Relationship Id="rId' . $n . '" Type="' . $rel_ns . '/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
			$wb_sheets .= '<sheet name="' . htmlspecialchars( $name, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '" sheetId="' . $n . '"' . ( ! empty( $sheet['hidden'] ) ? ' state="hidden"' : '' ) . ' r:id="rId' . $n . '"/>';
			$parts[ 'xl/worksheets/sheet' . $n . '.xml' ] = tmk_conv_xlsx_sheet_xml( (array) $sheet['fields'], (array) $sheet['rows'] );
		}
		$styles_id = count( $sheets ) + 1;
		$wb_rels  .= '<Relationship Id="rId' . $styles_id . '" Type="' . $rel_ns . '/styles" Target="styles.xml"/>';
		$parts['[Content_Types].xml']        = '<Types xmlns="' . $ox . 'package/2006/content-types">' . $ct . '</Types>';
		$parts['_rels/.rels']                = '<Relationships xmlns="' . $ox . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $rel_ns . '/officeDocument" Target="xl/workbook.xml"/></Relationships>';
		$parts['xl/_rels/workbook.xml.rels'] = '<Relationships xmlns="' . $ox . 'package/2006/relationships">' . $wb_rels . '</Relationships>';
		$parts['xl/workbook.xml']            = '<workbook xmlns="' . $sheet_ns . '" xmlns:r="' . $rel_ns . '"><bookViews><workbookView activeTab="0"/></bookViews><sheets>' . $wb_sheets . '</sheets></workbook>';
		// Stili: 0 = testo normale, 1 = intestazione (grassetto su fondo crema, colori del sito).
		$parts['xl/styles.xml'] = '<styleSheet xmlns="' . $sheet_ns . '"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF7F1E3"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
		foreach ( $parts as $name => $content ) {
			if ( ! $zip->addFromString( $name, $content ) ) {
				throw new RuntimeException( 'Parte non scritta.' );
			}
		}
		if ( ! $zip->close() ) {
			throw new RuntimeException( 'Archivio non chiuso.' );
		}
		return $tmp;
	} catch ( Throwable $e ) {
		if ( file_exists( $tmp ) ) {
			unlink( $tmp );
		}
		throw $e;
	}
}

/** Genera il file e lo invia al browser. */
function tmk_conv_team_xlsx( array $sheets ) {
	try {
		$tmp = tmk_conv_team_xlsx_build( $sheets );
	} catch ( Throwable $e ) {
		wp_die( 'Esportazione non disponibile.', '', array( 'response' => 503 ) );
	}
	try {
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="convenzioni-' . wp_date( 'Y-m-d' ) . '.xlsx"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp );
	} finally {
		unlink( $tmp );
	}
}
