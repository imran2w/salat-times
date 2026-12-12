<?php
/**
 * Read a timetable from an uploaded CSV or Excel (.xlsx) file.
 *
 * Files are read where PHP put them and are never stored or served.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Timetable file reader.
 */
final class Salat_Times_Import {

	/** Largest file accepted, in bytes. */
	const MAX_BYTES = 2097152;

	/** Largest XML part read from an XLSX file, uncompressed. */
	const MAX_XML_BYTES = 20971520;

	/** Most rows read. */
	const MAX_ROWS = 2000;

	/**
	 * Rows of cell strings from a file.
	 *
	 * @param string $path File path.
	 * @param string $name Original file name (for its extension).
	 * @return array[]|WP_Error
	 */
	public static function read( $path, $name ) {
		$size = @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- checked below.
		if ( ! $size ) {
			return new WP_Error( 'empty', __( 'The file is empty.', 'salat-times' ) );
		}
		if ( $size > self::MAX_BYTES ) {
			return new WP_Error( 'too_big', __( 'The file is larger than 2 MB. A year of times is far smaller: check that it is the right file.', 'salat-times' ) );
		}
		$extension = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
		if ( 'xlsx' === $extension ) {
			return self::read_xlsx( $path );
		}
		if ( in_array( $extension, array( 'csv', 'txt', 'data', 'tsv' ), true ) ) {
			return self::read_csv( $path );
		}
		if ( 'xls' === $extension || 'ods' === $extension ) {
			return new WP_Error( 'format', __( 'Save the spreadsheet as Excel Workbook (.xlsx) or CSV, then upload it again.', 'salat-times' ) );
		}
		return new WP_Error( 'format', __( 'Upload a .csv or .xlsx file.', 'salat-times' ) );
	}

	/**
	 * CSV (or the version 3 text file).
	 *
	 * @param string $path File path.
	 * @return array[]|WP_Error
	 */
	private static function read_csv( $path ) {
		$text = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded temporary file.
		if ( "\xEF\xBB\xBF" === substr( $text, 0, 3 ) ) {
			$text = substr( $text, 3 );
		}
		if ( ! seems_utf8( $text ) ) {
			$text = mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
		}
		if ( false !== strpos( $text, '--' ) ) {
			return self::text_rows( $text, '--' ); // Version 3 file.
		}

		// The separator is the one found most in the first lines.
		$sample = substr( $text, 0, 4000 );
		$counts = array(
			','  => substr_count( $sample, ',' ),
			';'  => substr_count( $sample, ';' ),
			"\t" => substr_count( $sample, "\t" ),
		);
		arsort( $counts );
		$separator = (string) key( $counts );

		$rows   = array();
		$handle = fopen( 'php://memory', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in memory.
		fwrite( $handle, $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		rewind( $handle );
		while ( count( $rows ) < self::MAX_ROWS && false !== ( $row = fgetcsv( $handle, 0, $separator, '"', '' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
			$rows[] = null === $row[0] ? array() : $row;
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return $rows;
	}

	/**
	 * Lines split by a fixed separator.
	 *
	 * @param string $text      Text.
	 * @param string $separator Separator.
	 * @return array[]
	 */
	private static function text_rows( $text, $separator ) {
		$rows = array();
		foreach ( array_slice( preg_split( '/\r\n|\r|\n/', $text ), 0, self::MAX_ROWS ) as $line ) {
			$rows[] = '' === trim( $line ) ? array() : explode( $separator, $line );
		}
		return $rows;
	}

	/**
	 * First worksheet of an Excel workbook. Excel dates and times become
	 * "MM-DD" and "HH:MM" text.
	 *
	 * @param string $path File path.
	 * @return array[]|WP_Error
	 */
	private static function read_xlsx( $path ) {
		$unreadable = new WP_Error( 'xlsx', __( 'This Excel file could not be read. Save it as CSV and upload that instead.', 'salat-times' ) );
		if ( ! class_exists( 'ZipArchive' ) || ! function_exists( 'simplexml_load_string' ) ) {
			return new WP_Error( 'xlsx', __( 'This server cannot read Excel files. Save the sheet as CSV and upload that instead.', 'salat-times' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path, ZipArchive::RDONLY ) ) {
			return $unreadable;
		}

		// Where the first sheet is.
		$sheet    = 'xl/worksheets/sheet1.xml';
		$workbook = self::xml( $zip, 'xl/workbook.xml' );
		$rels     = self::xml( $zip, 'xl/_rels/workbook.xml.rels' );
		if ( $workbook && $rels && isset( $workbook->sheets->sheet[0] ) ) {
			$id = (string) $workbook->sheets->sheet[0]->attributes( 'http://schemas.openxmlformats.org/officeDocument/2006/relationships' )->id;
			foreach ( $rels->Relationship as $rel ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- XML.
				if ( (string) $rel['Id'] === $id ) {
					$target = ltrim( (string) $rel['Target'], '/' );
					$sheet  = 0 === strpos( $target, 'xl/' ) ? $target : 'xl/' . $target;
				}
			}
		}

		// Shared text.
		$strings = array();
		$shared  = self::xml( $zip, 'xl/sharedStrings.xml' );
		if ( $shared ) {
			foreach ( $shared->si as $item ) {
				$text = '';
				foreach ( $item->xpath( './/*[local-name()="t"]' ) as $t ) {
					$text .= (string) $t;
				}
				$strings[] = $text;
			}
		}

		// 1904 date system (old Mac Excel).
		$base = 25569; // 1970-01-01 in the 1900 system.
		if ( $workbook && isset( $workbook->workbookPr['date1904'] ) && in_array( (string) $workbook->workbookPr['date1904'], array( '1', 'true' ), true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- XML.
			$base = 24107;
		}

		$xml = self::xml( $zip, $sheet );
		$zip->close();
		if ( ! $xml || ! isset( $xml->sheetData ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- XML.
			return $unreadable;
		}

		$rows = array();
		foreach ( $xml->sheetData->row as $row ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- XML.
			if ( count( $rows ) >= self::MAX_ROWS ) {
				break;
			}
			$cells = array();
			foreach ( $row->c as $cell ) {
				$column = self::column_index( (string) $cell['r'], count( $cells ) );
				if ( $column > 30 ) {
					continue;
				}
				$type = (string) $cell['t'];
				if ( 's' === $type ) {
					$value = $strings[ (int) $cell->v ] ?? '';
				} elseif ( 'inlineStr' === $type ) {
					$value = (string) $cell->is->t;
				} else {
					$value = (string) $cell->v;
					if ( '' !== $value && is_numeric( $value ) && 'str' !== $type && 'b' !== $type ) {
						$value = self::excel_number( (float) $value, 0 === $column, $base );
					}
				}
				$cells[ $column ] = $value;
			}
			// Fill gaps left by empty cells.
			$line = array();
			if ( $cells ) {
				for ( $i = 0, $last = max( array_keys( $cells ) ); $i <= $last; $i++ ) {
					$line[] = $cells[ $i ] ?? '';
				}
			}
			$rows[] = $line;
		}
		return $rows;
	}

	/**
	 * An Excel number as a date (first column) or a time.
	 *
	 * @param float $number    Cell value.
	 * @param bool  $date_cell First column.
	 * @param int   $base      Serial number of 1970-01-01.
	 * @return string
	 */
	private static function excel_number( $number, $date_cell, $base ) {
		if ( $date_cell ) {
			if ( $number < 1 ) {
				return (string) $number;
			}
			return gmdate( 'm-d', (int) round( ( floor( $number ) - $base ) * 86400 ) );
		}
		$minutes = (int) round( ( $number - floor( $number ) ) * 1440 ) % 1440;
		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
	}

	/**
	 * Column number from a cell reference ("C7" is 2).
	 *
	 * @param string $reference Cell reference.
	 * @param int    $fallback  Column to use without a reference.
	 * @return int
	 */
	private static function column_index( $reference, $fallback ) {
		if ( ! preg_match( '/^([A-Z]+)\d+$/', $reference, $m ) ) {
			return $fallback;
		}
		$index = 0;
		foreach ( str_split( $m[1] ) as $letter ) {
			$index = $index * 26 + ( ord( $letter ) - 64 );
		}
		return $index - 1;
	}

	/**
	 * One XML part of the workbook, or null.
	 *
	 * @param ZipArchive $zip  Workbook.
	 * @param string     $name Part name.
	 * @return SimpleXMLElement|null
	 */
	private static function xml( ZipArchive $zip, $name ) {
		$stat = $zip->statName( $name );
		if ( ! $stat || $stat['size'] > self::MAX_XML_BYTES ) {
			return null;
		}
		$data = $zip->getFromName( $name );
		if ( false === $data ) {
			return null;
		}
		$previous = libxml_use_internal_errors( true );
		$xml      = simplexml_load_string( $data, 'SimpleXMLElement', LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		return false === $xml ? null : $xml;
	}
}
