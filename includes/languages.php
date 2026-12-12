<?php
/**
 * Language presets: prayer names, headings, date names, digits and era.
 *
 * Filter `salat_times_languages` to add or change languages.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Built-in language presets.
 *
 * Each preset has:
 * - name:           Language name, in that language.
 * - months:         12 Hijri month names, Muharram first.
 * - gregorian:      12 Gregorian month names, January first.
 * - weekdays:       7 weekday names, Sunday first.
 * - weekdays_short: 7 short weekday names for calendar headings, Sunday first.
 * - digits:         Digits 0-9 as a 10-character string.
 * - era:            Text for the "E" format token (after the year).
 * - rtl:            True for right-to-left scripts.
 * - ordinal:        True if the "S" token (1st, 2nd...) applies.
 * - prayers:        Names of fajr, sunrise, dhuhr, asr, maghrib, isha, imsak, midnight, jumuah.
 * - headings:       Column headings: prayer, begins, jamaah.
 * - next:           Countdown text: %1$s = prayer, %2$s = time left.
 * - hours, minutes: Short words for the countdown.
 * - am, pm:         12-hour suffixes.
 * - periods:        Optional words before times (Bangla: ভোর, দুপুর...), keyed by prayer.
 *
 * @return array<string, array>
 */
function salat_times_language_presets() {
	$presets = array(
		'en' => array(
			'name'           => 'English',
			'months'         => array( 'Muharram', 'Safar', "Rabi' al-Awwal", "Rabi' al-Thani", 'Jumada al-Ula', 'Jumada al-Akhirah', 'Rajab', "Sha'ban", 'Ramadan', 'Shawwal', "Dhu al-Qa'dah", 'Dhu al-Hijjah' ),
			'gregorian'      => array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ),
			'weekdays'       => array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ),
			'weekdays_short' => array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ),
			'digits'         => '0123456789',
			'era'            => 'AH',
			'rtl'            => false,
			'ordinal'        => true,
		),
		'ar' => array(
			'name'           => 'العربية',
			'months'         => array( 'محرم', 'صفر', 'ربيع الأول', 'ربيع الآخر', 'جمادى الأولى', 'جمادى الآخرة', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة' ),
			'gregorian'      => array( 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر' ),
			'weekdays'       => array( 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت' ),
			'weekdays_short' => array( 'أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت' ),
			'digits'         => '٠١٢٣٤٥٦٧٨٩',
			'era'            => 'هـ',
			'rtl'            => true,
			'ordinal'        => false,
		),
		'bn' => array(
			'name'           => 'বাংলা',
			'months'         => array( 'মুহাররম', 'সফর', 'রবিউল আউয়াল', 'রবিউস সানি', 'জমাদিউল আউয়াল', 'জমাদিউস সানি', 'রজব', 'শাবান', 'রমজান', 'শাওয়াল', 'জিলকদ', 'জিলহজ' ),
			'gregorian'      => array( 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর' ),
			'weekdays'       => array( 'রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার' ),
			'weekdays_short' => array( 'রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি' ),
			'digits'         => '০১২৩৪৫৬৭৮৯',
			'era'            => 'হিজরি',
			'rtl'            => false,
			'ordinal'        => false,
		),
		'ur' => array(
			'name'           => 'اردو',
			'months'         => array( 'محرم', 'صفر', 'ربیع الاول', 'ربیع الثانی', 'جمادی الاول', 'جمادی الثانی', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذوالقعدہ', 'ذوالحجہ' ),
			'gregorian'      => array( 'جنوری', 'فروری', 'مارچ', 'اپریل', 'مئی', 'جون', 'جولائی', 'اگست', 'ستمبر', 'اکتوبر', 'نومبر', 'دسمبر' ),
			'weekdays'       => array( 'اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ' ),
			'weekdays_short' => array( 'اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ' ),
			'digits'         => '۰۱۲۳۴۵۶۷۸۹',
			'era'            => 'ہجری',
			'rtl'            => true,
			'ordinal'        => false,
		),
		'id' => array(
			'name'           => 'Bahasa Indonesia',
			'months'         => array( 'Muharam', 'Safar', 'Rabiulawal', 'Rabiulakhir', 'Jumadilawal', 'Jumadilakhir', 'Rajab', 'Syakban', 'Ramadan', 'Syawal', 'Zulkaidah', 'Zulhijah' ),
			'gregorian'      => array( 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' ),
			'weekdays'       => array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' ),
			'weekdays_short' => array( 'Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab' ),
			'digits'         => '0123456789',
			'era'            => 'H',
			'rtl'            => false,
			'ordinal'        => false,
		),
		'ms' => array(
			'name'           => 'Bahasa Melayu',
			'months'         => array( 'Muharam', 'Safar', 'Rabiulawal', 'Rabiulakhir', 'Jamadilawal', 'Jamadilakhir', 'Rejab', 'Syaaban', 'Ramadan', 'Syawal', 'Zulkaedah', 'Zulhijah' ),
			'gregorian'      => array( 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember' ),
			'weekdays'       => array( 'Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu' ),
			'weekdays_short' => array( 'Ahd', 'Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab' ),
			'digits'         => '0123456789',
			'era'            => 'H',
			'rtl'            => false,
			'ordinal'        => false,
		),
		'tr' => array(
			'name'           => 'Türkçe',
			'months'         => array( 'Muharrem', 'Safer', 'Rebiülevvel', 'Rebiülahir', 'Cemaziyelevvel', 'Cemaziyelahir', 'Recep', 'Şaban', 'Ramazan', 'Şevval', 'Zilkade', 'Zilhicce' ),
			'gregorian'      => array( 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık' ),
			'weekdays'       => array( 'Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi' ),
			'weekdays_short' => array( 'Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt' ),
			'digits'         => '0123456789',
			'era'            => 'H.',
			'rtl'            => false,
			'ordinal'        => false,
		),
	);

	$labels = array(
		'en' => array(
			'prayers'  => array( 'fajr' => 'Fajr', 'sunrise' => 'Sunrise', 'dhuhr' => 'Dhuhr', 'asr' => 'Asr', 'maghrib' => 'Maghrib', 'isha' => 'Isha', 'imsak' => 'Imsak', 'midnight' => 'Midnight', 'jumuah' => "Jumu'ah" ),
			'headings' => array( 'prayer' => 'Prayer', 'begins' => 'Begins', 'jamaah' => "Jama'ah" ),
			'next'     => '%1$s in %2$s',
			'hours'    => 'h',
			'minutes'  => 'min',
			'am'       => 'AM',
			'pm'       => 'PM',
			'table'    => array( 'date' => 'Date', 'hijri' => 'Hijri', 'print' => 'Print' ),
		),
		'ar' => array(
			'prayers'  => array( 'fajr' => 'الفجر', 'sunrise' => 'الشروق', 'dhuhr' => 'الظهر', 'asr' => 'العصر', 'maghrib' => 'المغرب', 'isha' => 'العشاء', 'imsak' => 'الإمساك', 'midnight' => 'منتصف الليل', 'jumuah' => 'الجمعة' ),
			'headings' => array( 'prayer' => 'الصلاة', 'begins' => 'الأذان', 'jamaah' => 'الإقامة' ),
			'next'     => '%1$s بعد %2$s',
			'hours'    => 'س',
			'minutes'  => 'د',
			'am'       => 'ص',
			'pm'       => 'م',
			'table'    => array( 'date' => 'التاريخ', 'hijri' => 'الهجري', 'print' => 'طباعة' ),
		),
		'bn' => array(
			'prayers'  => array( 'fajr' => 'ফজর', 'sunrise' => 'সূর্যোদয়', 'dhuhr' => 'যোহর', 'asr' => 'আসর', 'maghrib' => 'মাগরিব', 'isha' => 'এশা', 'imsak' => 'সাহরির শেষ', 'midnight' => 'মধ্যরাত', 'jumuah' => 'জুমা' ),
			'headings' => array( 'prayer' => 'ওয়াক্ত', 'begins' => 'শুরু', 'jamaah' => 'জামাত' ),
			'next'     => '%1$s: %2$s বাকি',
			'hours'    => 'ঘণ্টা',
			'minutes'  => 'মিনিট',
			'am'       => 'এএম',
			'pm'       => 'পিএম',
			'table'    => array( 'date' => 'তারিখ', 'hijri' => 'হিজরি', 'print' => 'প্রিন্ট' ),
			'periods'  => array( 'imsak' => 'ভোর', 'fajr' => 'ভোর', 'sunrise' => 'ভোর', 'dhuhr' => 'দুপুর', 'jumuah' => 'দুপুর', 'asr' => 'বিকাল', 'maghrib' => 'সন্ধ্যা', 'isha' => 'রাত', 'midnight' => 'রাত' ),
		),
		'ur' => array(
			'prayers'  => array( 'fajr' => 'فجر', 'sunrise' => 'طلوع آفتاب', 'dhuhr' => 'ظہر', 'asr' => 'عصر', 'maghrib' => 'مغرب', 'isha' => 'عشاء', 'imsak' => 'امساک', 'midnight' => 'نصف شب', 'jumuah' => 'جمعہ' ),
			'headings' => array( 'prayer' => 'نماز', 'begins' => 'اذان', 'jamaah' => 'جماعت' ),
			'next'     => '%1$s: %2$s باقی',
			'hours'    => 'گھنٹے',
			'minutes'  => 'منٹ',
			'am'       => 'صبح',
			'pm'       => 'شام',
			'table'    => array( 'date' => 'تاریخ', 'hijri' => 'ہجری', 'print' => 'پرنٹ' ),
		),
		'id' => array(
			'prayers'  => array( 'fajr' => 'Subuh', 'sunrise' => 'Terbit', 'dhuhr' => 'Zuhur', 'asr' => 'Asar', 'maghrib' => 'Magrib', 'isha' => 'Isya', 'imsak' => 'Imsak', 'midnight' => 'Tengah malam', 'jumuah' => 'Jumat' ),
			'headings' => array( 'prayer' => 'Salat', 'begins' => 'Waktu', 'jamaah' => 'Jamaah' ),
			'next'     => '%1$s dalam %2$s',
			'hours'    => 'jam',
			'minutes'  => 'menit',
			'am'       => 'AM',
			'pm'       => 'PM',
			'table'    => array( 'date' => 'Tanggal', 'hijri' => 'Hijriah', 'print' => 'Cetak' ),
		),
		'ms' => array(
			'prayers'  => array( 'fajr' => 'Subuh', 'sunrise' => 'Syuruk', 'dhuhr' => 'Zohor', 'asr' => 'Asar', 'maghrib' => 'Maghrib', 'isha' => 'Isyak', 'imsak' => 'Imsak', 'midnight' => 'Tengah malam', 'jumuah' => 'Jumaat' ),
			'headings' => array( 'prayer' => 'Solat', 'begins' => 'Waktu', 'jamaah' => 'Jemaah' ),
			'next'     => '%1$s dalam %2$s',
			'hours'    => 'jam',
			'minutes'  => 'minit',
			'am'       => 'PG',
			'pm'       => 'PTG',
			'table'    => array( 'date' => 'Tarikh', 'hijri' => 'Hijrah', 'print' => 'Cetak' ),
		),
		'tr' => array(
			'prayers'  => array( 'fajr' => 'İmsak', 'sunrise' => 'Güneş', 'dhuhr' => 'Öğle', 'asr' => 'İkindi', 'maghrib' => 'Akşam', 'isha' => 'Yatsı', 'imsak' => 'Sahur', 'midnight' => 'Gece yarısı', 'jumuah' => 'Cuma' ),
			'headings' => array( 'prayer' => 'Vakit', 'begins' => 'Ezan', 'jamaah' => 'Cemaat' ),
			'next'     => '%1$s vaktine %2$s',
			'hours'    => 'sa',
			'minutes'  => 'dk',
			'am'       => 'ÖÖ',
			'pm'       => 'ÖS',
			'table'    => array( 'date' => 'Tarih', 'hijri' => 'Hicri', 'print' => 'Yazdır' ),
		),
	);
	foreach ( $labels as $code => $label ) {
		$presets[ $code ] = array_merge( $presets[ $code ], array( 'periods' => array() ), $label );
	}

	/**
	 * Filters the language presets.
	 *
	 * @param array $presets Presets keyed by language code (see above for the keys).
	 */
	return apply_filters( 'salat_times_languages', $presets );
}
