<?php
/**
 * Hijri <-> Gregorian conversion (same as the Hijri Calendar plugin, under its own name).
 *
 * Uses the official Umm al-Qura calendar of Saudi Arabia for 1300-1500 AH
 * (1882-2077 CE). Outside that range it falls back to the arithmetic
 * (tabular) Islamic calendar, lined up with the table's first and last day
 * so dates never jump at the edges.
 *
 * Umm al-Qura month lengths: 1343-1500 AH from the hijridate project by
 * Mohammed Alshehri (MIT license), which follows the calendars published by
 * the Saudi authorities; 1300-1342 AH from the uCal2 class by Abdul-Aziz
 * Al-Oraij (GPL v2 or later), based on the tables of Robert van Gent.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Date conversion helpers. All days are Julian Day Numbers (JDN).
 */
final class Salat_Times_Hijri {

	/** First Hijri year in the Umm al-Qura table. */
	const UMALQURA_FIRST_YEAR = 1300;

	/** JDN of 1 Muharram 1300 AH (12 November 1882). */
	const UMALQURA_START_JDN = 2408762;

	/**
	 * Month lengths, one string per Hijri year from 1300 AH. Each digit is the
	 * last digit of a month's length: 9 = 29 days, 0 = 30 days. A few early
	 * published months had 28 (8) or 31 (1) days.
	 */
	const UMALQURA_MONTHS = array(
		'909099090900', // 1300
		'900909909900', // 1301
		'900090990990', // 1302
		'900090099099', // 1303
		'090090090909', // 1304
		'909090009090', // 1305
		'909909009090', // 1306
		'090909909009', // 1307
		'090090990909', // 1308
		'009009099099', // 1309
		'009000909909', // 1310
		'909000900990', // 1311
		'990900900099', // 1312
		'099090900090', // 1313
		'909909090090', // 1314
		'090990909090', // 1315
		'090090990909', // 1316
		'090090090990', // 1317
		'909090009099', // 1318
		'099090009009', // 1319
		'909909009000', // 1320
		'990990909000', // 1321
		'909099090900', // 1322
		'900909909090', // 1323
		'900900990909', // 1324
		'090900909090', // 1325
		'909090900900', // 1326
		'990990900090', // 1327
		'099099090090', // 1328
		'009909909090', // 1329
		'009090990909', // 1330
		'000909099090', // 1331
		'909000909909', // 1332
		'090900909090', // 1333
		'909090900909', // 1334
		'090909090900', // 1335
		'909090990900', // 1336
		'900909099090', // 1337
		'900090909909', // 1338
		'090009090990', // 1339
		'909009009099', // 1340
		'090909009090', // 1341
		'909090909009', // 1342
		'090090008000', // 1343
		'990909090909', // 1344
		'090919080090', // 1345
		'990090099009', // 1346
		'990090090099', // 1347
		'090909009918', // 1348
		'090909000810', // 1349
		'909099090090', // 1350
		'090909990090', // 1351
		'090909090909', // 1352
		'090090900990', // 1353
		'909090090909', // 1354
		'090909090090', // 1355
		'990909009909', // 1356
		'090909090900', // 1357
		'009099099009', // 1358
		'000909909909', // 1359
		'090909090900', // 1360
		'090909090909', // 1361
		'090909090909', // 1362
		'090909090900', // 1363
		'090909080009', // 1364
		'090909090900', // 1365
		'090909090909', // 1366
		'090909090909', // 1367
		'090909090900', // 1368
		'090909009009', // 1369
		'090909090909', // 1370
		'090990909000', // 1371
		'909090990900', // 1372
		'909090909090', // 1373
		'090909009900', // 1374
		'090909099009', // 1375
		'909900090909', // 1376
		'099090900900', // 1377
		'090909090909', // 1378
		'909090909090', // 1379
		'090909090909', // 1380
		'090090990909', // 1381
		'090090099090', // 1382
		'909009090909', // 1383
		'090909090909', // 1384
		'090099090009', // 1385
		'009909090900', // 1386
		'990909090900', // 1387
		'900909090909', // 1388
		'090909090900', // 1389
		'090909009099', // 1390
		'090909090900', // 1391
		'990909090900', // 1392
		'090999090900', // 1393
		'090909099009', // 1394
		'090090990909', // 1395
		'090009099090', // 1396
		'909009090909', // 1397
		'090909009090', // 1398
		'909090909009', // 1399
		'009099090900', // 1400
		'909090990909', // 1401
		'000909099090', // 1402
		'900090909909', // 1403
		'900900090990', // 1404
		'990090090909', // 1405
		'090909090090', // 1406
		'909090909090', // 1407
		'090909099090', // 1408
		'090090909909', // 1409
		'090009090990', // 1410
		'909009009099', // 1411
		'099009000909', // 1412
		'909900900900', // 1413
		'990990900090', // 1414
		'909099090090', // 1415
		'090909099090', // 1416
		'090900909099', // 1417
		'090900090909', // 1418
		'909090090090', // 1419
		'909909000090', // 1420
		'990999000090', // 1421
		'099099900090', // 1422
		'090909909090', // 1423
		'090090990909', // 1424
		'090090900909', // 1425
		'909090090090', // 1426
		'990909009009', // 1427
		'099099000900', // 1428
		'909909900900', // 1429
		'900990909090', // 1430
		'900909090990', // 1431
		'900090909099', // 1432
		'090090090909', // 1433
		'909090090099', // 1434
		'090909090090', // 1435
		'909090909090', // 1436
		'090099090990', // 1437
		'090009909909', // 1438
		'090009090990', // 1439
		'909000909099', // 1440
		'090900900909', // 1441
		'909090900909', // 1442
		'090909090900', // 1443
		'909009909090', // 1444
		'900090990990', // 1445
		'900090099099', // 1446
		'090009090909', // 1447
		'909009009090', // 1448
		'990909009009', // 1449
		'090990909009', // 1450
		'009099090909', // 1451
		'000909909090', // 1452
		'900099090909', // 1453
		'900090909090', // 1454
		'990090900909', // 1455
		'099090900090', // 1456
		'909909900900', // 1457
		'090990990090', // 1458
		'009099099009', // 1459
		'009090909900', // 1460
		'909009090909', // 1461
		'090909090090', // 1462
		'909909009009', // 1463
		'090990909000', // 1464
		'909099099000', // 1465
		'090909909090', // 1466
		'090090990909', // 1467
		'090090909090', // 1468
		'990090090099', // 1469
		'099009090009', // 1470
		'909909009009', // 1471
		'090909909009', // 1472
		'090090990909', // 1473
		'009009099090', // 1474
		'909000909909', // 1475
		'909000900990', // 1476
		'990900900099', // 1477
		'099090090090', // 1478
		'909909090090', // 1479
		'900990909090', // 1480
		'900900909909', // 1481
		'090090090990', // 1482
		'990090009099', // 1483
		'099009009009', // 1484
		'909900909000', // 1485
		'990909090900', // 1486
		'909090990900', // 1487
		'900909099090', // 1488
		'900090909909', // 1489
		'090090090990', // 1490
		'909090090900', // 1491
		'990909090090', // 1492
		'099090990090', // 1493
		'009909909090', // 1494
		'009090990909', // 1495
		'000909099090', // 1496
		'900900990909', // 1497
		'090900909090', // 1498
		'909090909009', // 1499
		'009909909000', // 1500
	);

	/** JDN of 1 Muharram 1 AH in the arithmetic calendar (16 July 622). */
	const CIVIL_EPOCH = 1948439;

	/**
	 * Start JDN of every month in the table, plus the day after the last month.
	 *
	 * @var int[]|null
	 */
	private static $month_starts = null;

	/**
	 * Build (once) the list of month start days from the table.
	 *
	 * @return int[]
	 */
	private static function month_starts() {
		if ( null === self::$month_starts ) {
			$jdn    = self::UMALQURA_START_JDN;
			$starts = array( $jdn );
			foreach ( self::UMALQURA_MONTHS as $year_bits ) {
				$count = strlen( $year_bits );
				for ( $i = 0; $i < $count; $i++ ) {
					$digit    = (int) $year_bits[ $i ];
					$jdn     += $digit < 5 ? 30 + $digit : 20 + $digit;
					$starts[] = $jdn;
				}
			}
			self::$month_starts = $starts;
		}
		return self::$month_starts;
	}

	/**
	 * Gregorian date to JDN.
	 *
	 * @param int $year  Year.
	 * @param int $month Month 1-12.
	 * @param int $day   Day of month.
	 * @return int
	 */
	public static function gregorian_to_jdn( $year, $month, $day ) {
		$a = intdiv( 14 - $month, 12 );
		$y = $year + 4800 - $a;
		$m = $month + 12 * $a - 3;
		return $day + intdiv( 153 * $m + 2, 5 ) + 365 * $y + intdiv( $y, 4 ) - intdiv( $y, 100 ) + intdiv( $y, 400 ) - 32045;
	}

	/**
	 * JDN to Gregorian date.
	 *
	 * @param int $jdn Julian Day Number.
	 * @return int[] [ year, month, day ]
	 */
	public static function jdn_to_gregorian( $jdn ) {
		$a = $jdn + 32044;
		$b = intdiv( 4 * $a + 3, 146097 );
		$c = $a - intdiv( 146097 * $b, 4 );
		$d = intdiv( 4 * $c + 3, 1461 );
		$e = $c - intdiv( 1461 * $d, 4 );
		$m = intdiv( 5 * $e + 2, 153 );
		return array(
			100 * $b + $d - 4800 + intdiv( $m, 10 ),
			$m + 3 - 12 * intdiv( $m, 10 ),
			$e - intdiv( 153 * $m + 2, 5 ) + 1,
		);
	}

	/**
	 * Day of the week for a JDN.
	 *
	 * @param int $jdn Julian Day Number.
	 * @return int 0 = Sunday ... 6 = Saturday.
	 */
	public static function weekday( $jdn ) {
		return ( $jdn + 1 ) % 7;
	}

	/**
	 * Is this Hijri month covered by the Umm al-Qura table?
	 *
	 * @param int $year  Hijri year.
	 * @param int $month Hijri month 1-12.
	 * @return bool
	 */
	private static function in_table( $year, $month ) {
		$index = ( $year - self::UMALQURA_FIRST_YEAR ) * 12 + $month - 1;
		return $index >= 0 && $index < count( self::month_starts() ) - 1;
	}

	/**
	 * Hijri date to JDN.
	 *
	 * @param int $year  Hijri year.
	 * @param int $month Hijri month 1-12.
	 * @param int $day   Day of month (1-30).
	 * @return int
	 */
	public static function hijri_to_jdn( $year, $month, $day ) {
		if ( self::in_table( $year, $month ) ) {
			$starts = self::month_starts();
			return $starts[ ( $year - self::UMALQURA_FIRST_YEAR ) * 12 + $month - 1 ] + $day - 1;
		}
		return self::civil_to_jdn( $year, $month, $day ) + self::civil_shift( $year < self::UMALQURA_FIRST_YEAR );
	}

	/**
	 * Days to add to the arithmetic calendar so that it joins the table
	 * without a gap or overlap.
	 *
	 * @param bool $before True for dates before the table, false for after it.
	 * @return int
	 */
	private static function civil_shift( $before ) {
		$starts = self::month_starts();
		if ( $before ) {
			return $starts[0] - self::civil_to_jdn( self::UMALQURA_FIRST_YEAR, 1, 1 );
		}
		$last_year = self::UMALQURA_FIRST_YEAR + count( self::UMALQURA_MONTHS );
		return end( $starts ) - self::civil_to_jdn( $last_year, 1, 1 );
	}

	/**
	 * JDN to Hijri date.
	 *
	 * @param int $jdn Julian Day Number.
	 * @return int[] [ year, month, day ]
	 */
	public static function jdn_to_hijri( $jdn ) {
		$starts = self::month_starts();
		$last   = count( $starts ) - 1;
		if ( $jdn < $starts[0] || $jdn >= $starts[ $last ] ) {
			return self::jdn_to_civil( $jdn - self::civil_shift( $jdn < $starts[0] ) );
		}
		// Binary search for the month that contains the day.
		$low  = 0;
		$high = $last - 1;
		while ( $low < $high ) {
			$mid = intdiv( $low + $high + 1, 2 );
			if ( $starts[ $mid ] <= $jdn ) {
				$low = $mid;
			} else {
				$high = $mid - 1;
			}
		}
		return array(
			self::UMALQURA_FIRST_YEAR + intdiv( $low, 12 ),
			$low % 12 + 1,
			$jdn - $starts[ $low ] + 1,
		);
	}

	/**
	 * Number of days (29 or 30) in a Hijri month.
	 *
	 * @param int $year  Hijri year.
	 * @param int $month Hijri month 1-12.
	 * @return int
	 */
	public static function month_length( $year, $month ) {
		$next_year  = 12 === $month ? $year + 1 : $year;
		$next_month = 12 === $month ? 1 : $month + 1;
		return self::hijri_to_jdn( $next_year, $next_month, 1 ) - self::hijri_to_jdn( $year, $month, 1 );
	}

	/**
	 * Arithmetic Islamic calendar: Hijri date to JDN.
	 *
	 * @param int $year  Hijri year.
	 * @param int $month Hijri month.
	 * @param int $day   Day.
	 * @return int
	 */
	private static function civil_to_jdn( $year, $month, $day ) {
		return $day + (int) ceil( 29.5 * ( $month - 1 ) ) + ( $year - 1 ) * 354 + (int) floor( ( 3 + 11 * $year ) / 30 ) + self::CIVIL_EPOCH;
	}

	/**
	 * Arithmetic Islamic calendar: JDN to Hijri date.
	 *
	 * @param int $jdn Julian Day Number.
	 * @return int[] [ year, month, day ]
	 */
	private static function jdn_to_civil( $jdn ) {
		$year  = (int) floor( ( 30 * ( $jdn - self::CIVIL_EPOCH - 1 ) + 10646 ) / 10631 );
		$month = (int) min( 12, ceil( ( $jdn - 29 - self::civil_to_jdn( $year, 1, 1 ) ) / 29.5 ) + 1 );
		$day   = $jdn - self::civil_to_jdn( $year, $month, 1 ) + 1;
		return array( $year, $month, $day );
	}
}
