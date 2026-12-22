<?php

// Writes e2e/phones.json from Google's libphonenumber for PHP: for every country, its example
// mobile and fixed-line numbers, written each way, and a number too short to be valid; then the
// numbers below, which show the mobile checks. Rust and Go must give the same answers, from the
// same data (data/phone/). Run: php e2e/phones.php

use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

require __DIR__.'/../vendor/autoload.php';

/** Numbers that show the mobile checks, with why each is here. */
const MORE = [
    ['0712 345678', 'KE'],     // Safaricom
    ['+254 712 345 678', 'KE'],
    ['0110 123456', 'KE'],     // Safaricom
    ['0180 123456', 'KE'],     // Safaricom's 0180 to 0184, from August 2026
    ['0181 123456', 'KE'],
    ['0182 123456', 'KE'],
    ['0183 123456', 'KE'],
    ['0184 123456', 'KE'],
    ['0144 123456', 'KE'],     // Safaricom
    ['0100 123456', 'KE'],     // Airtel
    ['0733 123456', 'KE'],     // Airtel
    ['0135 123456', 'KE'],     // Airtel, since the December 2026 plan
    ['0770 123456', 'KE'],     // Telkom
    ['0121 123456', 'KE'],     // Infura
    ['0190 123456', 'KE'],     // not given to anyone yet: a mobile length, not valid
    ['0109 123456', 'KE'],     // not given to anyone yet
    ['020 2012345', 'KE'],     // a Nairobi landline: valid, not mobile
    ['0800 223456', 'KE'],     // toll-free: valid, not mobile
    ['0712 3456', 'KE'],       // too short
    ['0712 3456789', 'KE'],    // too long
    ['+44 7400 123456', 'KE'], // a UK mobile is not Kenyan
    ['0754 123456', 'TZ'],     // Vodacom
    ['0744 123456', 'TZ'],     // Vodacom
    ['0784 123456', 'TZ'],     // Airtel
    ['0684 123456', 'TZ'],     // Airtel
    ['0714 123456', 'TZ'],     // Yas, formerly Tigo
    ['0654 123456', 'TZ'],     // Yas
    ['0614 123456', 'TZ'],     // Viettel, sold as Halotel
    ['0734 123456', 'TZ'],     // Tanzania Telecom (TTCL)
    ['0641 234567', 'TZ'],     // not given to anyone yet: a mobile length, not valid
    ['+255 754 123 456', 'TZ'],
    ['022 2123456', 'TZ'],     // a Dar es Salaam landline: valid, not mobile
    ['0800 123456', 'TZ'],     // toll-free: valid, not mobile
    ['0754 12345', 'TZ'],      // too short: the 0 must not count towards the length
    ['0754 1234567', 'TZ'],    // too long
    ['+254 712 345 678', 'TZ'], // a Kenyan mobile is not Tanzanian
    ['0772 123456', 'UG'],     // MTN
    ['0762 123456', 'UG'],     // MTN
    ['0724 123456', 'UG'],     // MTN
    ['0752 123456', 'UG'],     // Airtel
    ['0702 123456', 'UG'],     // Airtel
    ['0731 123456', 'UG'],     // Airtel
    ['0712 123456', 'UG'],     // UTL
    ['0727 123456', 'UG'],     // LycaMobile
    ['0721 012345', 'UG'],     // Savanna: 07210 within LycaMobile's 0721
    ['0724 012345', 'UG'],     // Hamilton Telecom: 07240 within MTN's 0724
    ['0720 123456', 'UG'],     // Smile
    ['0734 012345', 'UG'],     // Roke Telkom, which holds only 07340
    ['0728 012345', 'UG'],     // Talkio, which holds only 07280
    ['0799 123456', 'UG'],     // Africell, which left Uganda in 2021
    ['0722 123456', 'UG'],     // not given to anyone yet: a mobile length, not valid
    ['+256 772 123 456', 'UG'],
    ['0414 123456', 'UG'],     // a Kampala landline: valid, not mobile
    ['0800 123456', 'UG'],     // toll-free: valid, not mobile
    ['0772 12345', 'UG'],      // too short: the 0 must not count towards the length
    ['0772 1234567', 'UG'],    // too long
    ['+254 712 345 678', 'UG'], // a Kenyan mobile is not Ugandan
    ['0788 123456', 'RW'],     // MTN
    ['0790 123456', 'RW'],     // MTN
    ['0722 123456', 'RW'],     // Airtel
    ['0732 123456', 'RW'],     // Airtel
    ['0772 123456', 'RW'],     // KtRN
    ['0752 123456', 'RW'],     // not given to anyone yet: a mobile length, not valid
    ['+250 788 123 456', 'RW'],
    ['0252 123456', 'RW'],     // a Kigali landline: valid, not mobile
    ['0800 123456', 'RW'],     // toll-free: valid, not mobile
    ['0788 12345', 'RW'],      // too short: the 0 must not count towards the length
    ['0788 1234567', 'RW'],    // too long
    ['+256 772 123 456', 'RW'], // a Ugandan mobile is not Rwandan
    ['69 12 34 56', 'BI'],     // Lumitel
    ['61 12 34 56', 'BI'],     // Lumitel
    ['79 12 34 56', 'BI'],     // Leo (Econet)
    ['71 12 34 56', 'BI'],     // Leo
    ['29 12 34 56', 'BI'],     // Leo
    ['77 12 34 56', 'BI'],     // Onatel
    ['75 12 34 56', 'BI'],     // Smart Mobile
    ['73 12 34 56', 'BI'],     // not given to anyone yet: a mobile length, not valid
    ['+257 79 12 34 56', 'BI'],
    ['22 22 12 34', 'BI'],     // a Bujumbura landline: valid, not mobile
    ['7912 345', 'BI'],        // too short: Burundi has no trunk prefix
    ['79 12 34 567', 'BI'],    // too long
    ['+250 788 123 456', 'BI'], // a Rwandan mobile is not Burundian
    ['0912 345 678', 'SS'],    // Zain
    ['0922 345 678', 'SS'],    // MTN
    ['0992 345 678', 'SS'],    // MTN
    ['0982 345 678', 'SS'],    // Digitel
    ['0972 345 678', 'SS'],    // Gemtel
    ['0952 345 678', 'SS'],    // Network of the World
    ['0122 345 678', 'SS'],    // Sudatel
    ['0942 345 678', 'SS'],    // not given to anyone yet: a mobile length, not valid
    ['+211 912 345 678', 'SS'],
    ['0182 345 678', 'SS'],    // a landline: valid, not mobile
    ['0912 345 67', 'SS'],     // too short: the 0 doesn't count
    ['0912 345 6789', 'SS'],   // too long
    ['+256 772 123 456', 'SS'], // a Ugandan mobile is not South Sudanese
    ['0812 345 678', 'CD'],    // Vodacom
    ['0822 345 678', 'CD'],    // Vodacom
    ['0842 345 678', 'CD'],    // Orange
    ['0892 345 678', 'CD'],    // Orange
    ['0972 345 678', 'CD'],    // Airtel
    ['0992 345 678', 'CD'],    // Airtel
    ['0902 345 678', 'CD'],    // Africell
    ['0932 345 678', 'CD'],    // not given to anyone yet: a mobile length, not valid
    ['+243 812 345 678', 'CD'],
    ['0812 345 67', 'CD'],     // too short: the 0 doesn't count
    ['0812 345 6789', 'CD'],   // too long
    ['+250 788 123 456', 'CD'], // a Rwandan mobile is not Congolese
    ['061 234 5678', 'SO'],    // Hormuud
    ['077 234 5678', 'SO'],    // Hormuud
    ['063 234 5678', 'SO'],    // Telesom
    ['090 234 5678', 'SO'],    // Golis Telecom
    ['062 234 5678', 'SO'],    // Somtel
    ['065 234 5678', 'SO'],    // Somtel
    ['071 234 5678', 'SO'],    // Amtel
    ['+252 61 234 5678', 'SO'],
    ['061 234 567', 'SO'],     // eight digits: Google still accepts the older length
    ['061 234', 'SO'],         // too short
    ['061 234 56789', 'SO'],   // too long
    ['040 12345', 'SO'],       // a landline
    ['+254 712 345 678', 'SO'], // a Kenyan mobile is not Somali
    ['0911 234 567', 'ET'],    // Ethio Telecom
    ['0812 345 678', 'ET'],    // Ethio Telecom
    ['0701 234 567', 'ET'],    // Safaricom
    ['0777 123 456', 'ET'],    // Safaricom
    ['0741 234 567', 'ET'],    // not given to anyone yet: a mobile length, not valid
    ['+251 911 234 567', 'ET'],
    ['0911 234 56', 'ET'],     // a digit short
    ['0911 234 5678', 'ET'],   // too long
    ['+254 712 345 678', 'ET'], // a Kenyan mobile is not Ethiopian
    ['0966 123 456', 'ZM'],    // MTN
    ['0761 234 567', 'ZM'],    // MTN
    ['0971 234 567', 'ZM'],    // Airtel
    ['0771 234 567', 'ZM'],    // Airtel
    ['0955 123 456', 'ZM'],    // ZAMTEL
    ['0981 234 567', 'ZM'],    // Beeline Telecoms
    ['0941 234 567', 'ZM'],    // not given to anyone yet: a mobile length, not valid
    ['+260 966 123 456', 'ZM'],
    ['0966 123 45', 'ZM'],     // a digit short
    ['0966 123 4567', 'ZM'],   // too long
    ['+251 911 234 567', 'ZM'], // an Ethiopian mobile is not Zambian
    ['0888 123 456', 'MW'],    // TNM
    ['0899 123 456', 'MW'],    // TNM
    ['0991 234 567', 'MW'],    // Airtel
    ['0981 234 567', 'MW'],    // Airtel
    ['0911 234 567', 'MW'],    // not given to anyone yet: a mobile length, not valid
    ['+265 991 234 567', 'MW'],
    ['0991 234 56', 'MW'],     // a digit short
    ['0991 234 5678', 'MW'],   // too long
    ['+260 966 123 456', 'MW'], // a Zambian mobile is not Malawian
    ['84 123 4567', 'MZ'],     // Vodacom: no trunk 0 in Mozambique
    ['85 123 4567', 'MZ'],     // Vodacom
    ['86 123 4567', 'MZ'],     // Movitel
    ['87 123 4567', 'MZ'],     // Movitel
    ['81 123 4567', 'MZ'],     // not given to anyone: a mobile length, not valid
    ['084 123 4567', 'MZ'],    // a trunk 0 Mozambique doesn't use
    ['+258 84 123 4567', 'MZ'],
    ['84 123 456', 'MZ'],      // a digit short
    ['84 123 45678', 'MZ'],    // too long
    ['+265 991 234 567', 'MZ'], // a Malawian mobile is not Mozambican
    ['0771 234 567', 'ZW'],    // Econet
    ['0782 345 678', 'ZW'],    // Econet
    ['0721 234 567', 'ZW'],    // Net*One
    ['0733 123 456', 'ZW'],    // Telecel
    ['0741 234 567', 'ZW'],    // not given to anyone: a mobile length, not valid
    ['+263 77 123 4567', 'ZW'],
    ['0771 234 56', 'ZW'],     // a digit short
    ['0771 234 5678', 'ZW'],   // too long
    ['+258 84 123 4567', 'ZW'], // a Mozambican mobile is not Zimbabwean
    ['033 12 345 67', 'MG'],   // Airtel
    ['034 12 345 67', 'MG'],   // Yas
    ['037 12 345 67', 'MG'],   // Orange
    ['038 12 345 67', 'MG'],   // Yas
    ['031 12 345 67', 'MG'],   // not a mobile range
    ['+261 34 12 345 67', 'MG'],
    ['034 12 345 6', 'MG'],    // a digit short
    ['034 12 345 678', 'MG'],  // too long
    ['+263 77 123 4567', 'MG'], // a Zimbabwean mobile is not Malagasy
    ['5812 3456', 'LS'],       // Vodacom
    ['6212 3456', 'LS'],       // Econet
    ['6812 3456', 'LS'],       // Econet
    ['7123 4567', 'LS'],       // not a mobile range
    ['05812 3456', 'LS'],      // Lesotho has no trunk 0
    ['+266 5812 3456', 'LS'],
    ['5812 345', 'LS'],        // a digit short
    ['5812 34567', 'LS'],      // too long
    ['+261 34 12 345 67', 'LS'], // a Malagasy mobile is not from Lesotho
    ['7812 3456', 'SZ'],       // Swazi MTN
    ['7912 3456', 'SZ'],       // Eswatini Mobile
    ['7512 3456', 'SZ'],       // Eswatini Mobile
    ['7712 3456', 'SZ'],       // SPTC
    ['7412 3456', 'SZ'],       // not a mobile range
    ['+268 7612 3456', 'SZ'],
    ['7812 345', 'SZ'],        // a digit short
    ['7812 34567', 'SZ'],      // too long
    ['+266 5812 3456', 'SZ'],  // a Lesotho mobile is not from Eswatini
    ['06 612 3456', 'CG'],     // MTN
    ['05 512 3456', 'CG'],     // Airtel
    ['04 412 3456', 'CG'],     // Warid
    ['01 123 4567', 'CG'],     // Equateur Telecom
    ['03 123 4567', 'CG'],     // not a mobile range
    ['+242 06 612 3456', 'CG'], // the leading 0 stays after +242
    ['06 612 345', 'CG'],      // a digit short
    ['06 612 34567', 'CG'],    // too long
    ['+268 7812 3456', 'CG'],  // a Swazi mobile is not from Congo
    ['74 123 456', 'BW'],      // Mascom
    ['72 123 456', 'BW'],      // Orange
    ['73 123 456', 'BW'],      // BTC Mobile
    ['75 412 345', 'BW'],      // Mascom, in a range split three ways
    ['79 281 234', 'BW'],      // not a mobile range
    ['+267 72 123 456', 'BW'],
    ['72 123 45', 'BW'],       // a digit short
    ['72 123 4567', 'BW'],     // too long
    ['+242 06 612 3456', 'BW'], // a Congolese mobile is not from Botswana
    ['024 123 4567', 'GH'],    // MTN
    ['020 123 4567', 'GH'],    // Telecel
    ['027 123 4567', 'GH'],    // at (AirtelTigo)
    ['059 123 4567', 'GH'],    // MTN
    ['052 123 4567', 'GH'],    // not a mobile range
    ['+233 24 123 4567', 'GH'], // the trunk 0 is dropped after +233
    ['024 123 456', 'GH'],     // a digit short
    ['024 123 45678', 'GH'],   // too long
    ['+267 72 123 456', 'GH'], // a Botswana mobile is not from Ghana
    ['0771 234 567', 'LR'],    // Orange
    ['0760 123 456', 'LR'],    // Orange
    ['0886 123 456', 'LR'],    // Lonestar Cell
    ['0555 123 456', 'LR'],    // Lonestar Cell
    ['0751 234 567', 'LR'],    // not a mobile range
    ['+231 88 612 3456', 'LR'], // the trunk 0 is dropped after +231
    ['0886 123 45', 'LR'],     // a digit short
    ['0886 123 4567', 'LR'],   // too long
    ['+233 24 123 4567', 'LR'], // a Ghanaian mobile is not from Liberia
    ['076 123 456', 'SL'],     // Orange
    ['077 123 456', 'SL'],     // Africell
    ['088 123 456', 'SL'],     // Africell
    ['034 123 456', 'SL'],     // QCELL
    ['050 123 456', 'SL'],     // not a mobile range
    ['+232 76 123 456', 'SL'], // the trunk 0 is dropped after +232
    ['076 123 45', 'SL'],      // a digit short
    ['076 123 4567', 'SL'],    // too long
    ['+231 77 123 4567', 'SL'], // a Liberian mobile is not from Sierra Leone
    ['770 1234', 'GM'],        // Africell
    ['310 1234', 'GM'],        // QCell
    ['990 1234', 'GM'],        // Gamcel
    ['610 1234', 'GM'],        // Comium
    ['800 1234', 'GM'],        // a fixed line, not a mobile
    ['+220 770 1234', 'GM'],   // no trunk 0: the same seven digits after +220
    ['770 123', 'GM'],         // a digit short
    ['770 12345', 'GM'],       // too long
    ['+232 76 123 456', 'GM'], // a Sierra Leonean mobile is not from The Gambia
    ['77 123 45 67', 'SN'],    // Orange
    ['78 123 45 67', 'SN'],    // Orange
    ['76 123 45 67', 'SN'],    // Yas
    ['75 123 45 67', 'SN'],    // Promobile
    ['74 123 45 67', 'SN'],    // not a mobile range
    ['+221 77 123 45 67', 'SN'], // no trunk 0: the same nine digits after +221
    ['77 123 45 6', 'SN'],     // a digit short
    ['77 123 45 678', 'SN'],   // too long
    ['+220 770 1234', 'SN'],   // a Gambian mobile is not from Senegal
    ['07 07 12 34 56', 'CI'],  // Orange
    ['05 05 12 34 56', 'CI'],  // MTN
    ['01 01 12 34 56', 'CI'],  // Moov
    ['09 01 12 34 56', 'CI'],  // not a mobile range
    ['+225 07 07 12 34 56', 'CI'], // the leading 0 stays after +225
    ['07 07 12 34 5', 'CI'],   // a digit short
    ['07 07 12 34 567', 'CI'], // too long
    ['+221 77 123 45 67', 'CI'], // a Senegalese mobile is not from Côte d'Ivoire
    ['76 12 34 56', 'ML'],     // Orange
    ['66 12 34 56', 'ML'],     // Sotelma (Malitel)
    ['50 12 34 56', 'ML'],     // Atel (Telecel)
    ['40 12 34 56', 'ML'],     // a fixed line, not a mobile
    ['+223 76 12 34 56', 'ML'], // no trunk 0: the same eight digits after +223
    ['76 12 34 5', 'ML'],      // a digit short
    ['76 12 34 567', 'ML'],    // too long
    ['+225 07 07 12 34 56', 'ML'], // an Ivorian mobile is not from Mali
    ['76 12 34 56', 'BF'],     // Orange
    ['71 23 45 67', 'BF'],     // Moov Africa
    ['78 12 34 56', 'BF'],     // Telecel Faso
    ['30 12 34 56', 'BF'],     // not a valid range
    ['+226 76 12 34 56', 'BF'], // no trunk 0: the same eight digits after +226
    ['76 12 34 5', 'BF'],      // a digit short
    ['76 12 34 567', 'BF'],    // too long
    ['+223 76 12 34 56', 'BF'], // a Malian mobile is not from Burkina Faso
    ['620 12 34 56', 'GN'],    // Orange
    ['661 23 45 67', 'GN'],    // Areeba (MTN)
    ['655 12 34 56', 'GN'],    // Cellcom
    ['500 12 34 56', 'GN'],    // not a valid range
    ['+224 620 12 34 56', 'GN'], // no trunk 0: the same nine digits after +224
    ['620 12 34 5', 'GN'],     // a digit short
    ['620 12 34 567', 'GN'],   // too long
    ['+226 76 12 34 56', 'GN'], // a Burkinabè mobile is not from Guinea
    ['96 12 34 56', 'NE'],     // Airtel
    ['90 12 34 56', 'NE'],     // Orange
    ['94 12 34 56', 'NE'],     // Moov
    ['30 12 34 56', 'NE'],     // not a valid range
    ['+227 96 12 34 56', 'NE'], // no trunk 0: the same eight digits after +227
    ['96 12 34 5', 'NE'],      // a digit short
    ['96 12 34 567', 'NE'],    // too long
    ['+223 76 12 34 56', 'NE'], // a Malian mobile is not from Niger
    ['91 23 45 67', 'TG'],     // Togo Telecom
    ['99 12 34 56', 'TG'],     // Moov
    ['70 12 34 56', 'TG'],     // Togo Telecom
    ['30 12 34 56', 'TG'],     // not a valid range
    ['+228 99 12 34 56', 'TG'], // no trunk 0: the same eight digits after +228
    ['90 12 34 5', 'TG'],      // a digit short
    ['90 12 34 567', 'TG'],    // too long
    ['+227 96 12 34 56', 'TG'], // a Nigerien mobile is not from Togo
    ['01 96 12 34 56', 'BJ'],  // MTN
    ['01 94 12 34 56', 'BJ'],  // Moov
    ['01 40 12 34 56', 'BJ'],  // Celtiis
    ['01 30 12 34 56', 'BJ'],  // not a valid range
    ['96 12 34 56', 'BJ'],     // the old eight-digit form, without 01, is no longer valid
    ['+229 01 96 12 34 56', 'BJ'], // the leading 01 stays after +229
    ['01 96 12 34 5', 'BJ'],   // a digit short
    ['01 96 12 34 567', 'BJ'], // too long
    ['+228 99 12 34 56', 'BJ'], // a Togolese mobile is not from Benin
    ['6 77 12 34 56', 'CM'],   // MTN Cameroon
    ['6 53 12 34 56', 'CM'],   // MTN Cameroon: 650 to 654
    ['6 55 12 34 56', 'CM'],   // Orange: 655 to 659, in the same 65 block
    ['6 99 12 34 56', 'CM'],   // Orange
    ['6 85 12 34 56', 'CM'],   // NEXTTEL
    ['6 20 12 34 56', 'CM'],   // Camtel
    ['5 12 34 56 78', 'CM'],   // not a valid range
    ['77 12 34 56', 'CM'],     // the old eight-digit form, without 6, is no longer valid
    ['+237 6 77 12 34 56', 'CM'], // no trunk 0: the same nine digits after +237
    ['6 77 12 34 5', 'CM'],    // a digit short
    ['6 77 12 34 567', 'CM'],  // too long
    ['+229 01 96 12 34 56', 'CM'], // a Beninese mobile is not from Cameroon
    ['077 12 34 56', 'GA'],    // Airtel
    ['074 12 34 56', 'GA'],    // Airtel
    ['062 12 34 56', 'GA'],    // Libertis
    ['065 12 34 56', 'GA'],    // Moov: 65, inside Libertis's 6 block
    ['066 12 34 56', 'GA'],    // Libertis
    ['050 12 34 56', 'GA'],    // not a valid range
    ['+241 77 12 34 56', 'GA'], // the trunk 0 is dropped after +241
    ['+241 077 12 34 56', 'GA'], // and read the same if it is kept
    ['07 12 34 56', 'GA'],     // the older eight-digit form is still valid: Airtel
    ['077 12 34 5', 'GA'],     // a digit short, so read as the older form 07 71 23 45
    ['077 12 34 567', 'GA'],   // too long
    ['+237 6 77 12 34 56', 'GA'], // a Cameroonian mobile is not from Gabon
    ['66 12 34 56', 'TD'],     // Airtel
    ['85 12 34 56', 'TD'],     // Airtel
    ['99 12 34 56', 'TD'],     // Moov
    ['90 12 34 56', 'TD'],     // Moov
    ['77 12 34 56', 'TD'],     // Sotel
    ['50 12 34 56', 'TD'],     // not a valid range
    ['+235 66 12 34 56', 'TD'], // no trunk 0: the same eight digits after +235
    ['66 12 34 5', 'TD'],      // a digit short
    ['66 12 34 567', 'TD'],    // too long
    ['+241 77 12 34 56', 'TD'], // a Gabonese mobile is not from Chad
    ['72 12 34 56', 'CF'],     // Orange
    ['75 12 34 56', 'CF'],     // Telecel
    ['77 12 34 56', 'CF'],     // Nationlink
    ['70 12 34 56', 'CF'],     // A-Cell
    ['71 12 34 56', 'CF'],     // not a valid range
    ['+236 72 12 34 56', 'CF'], // no trunk 0: the same eight digits after +236
    ['72 12 34 5', 'CF'],      // a digit short
    ['72 12 34 567', 'CF'],    // too long
    ['+235 66 12 34 56', 'CF'], // a Chadian mobile is not from the Central African Republic
    ['222 45 67 89', 'GQ'],    // GETESA
    ['551 23 45 67', 'GQ'],    // Muni
    ['444 12 34 56', 'GQ'],    // not a valid range
    ['+240 222 45 67 89', 'GQ'], // no trunk 0: the same nine digits after +240
    ['222 45 67 8', 'GQ'],     // a digit short
    ['222 45 67 890', 'GQ'],   // too long
    ['+236 72 12 34 56', 'GQ'], // a Central African mobile is not from Equatorial Guinea
    ['332 45 67', 'KM'],       // Comores Telecom
    ['432 45 67', 'KM'],       // TELCO
    ['532 45 67', 'KM'],       // not a valid range
    ['+269 332 45 67', 'KM'],  // no trunk 0: the same seven digits after +269
    ['332 45 6', 'KM'],        // a digit short
    ['332 45 678', 'KM'],      // too long
    ['+240 222 45 67 89', 'KM'], // an Equatoguinean mobile is not from Comoros
    ['77 12 34 56', 'DJ'],     // Evatis
    ['21 35 12 34', 'DJ'],     // a landline
    ['70 12 34 56', 'DJ'],     // not a valid range
    ['+253 77 12 34 56', 'DJ'], // no trunk 0: the same eight digits after +253
    ['77 12 34 5', 'DJ'],      // a digit short
    ['77 12 34 567', 'DJ'],    // too long
    ['+269 332 45 67', 'DJ'],  // a Comorian mobile is not from Djibouti
    ['22 34 56 78', 'MR'],  // Chinguitel
    ['33 45 67 89', 'MR'],  // Mattel
    ['46 12 34 56', 'MR'],  // Mauritel
    ['77 12 34 56', 'MR'],  // Rimatel
    ['45 25 12 34', 'MR'],  // a landline
    ['25 12 34 56', 'MR'],  // neither a mobile nor a landline range
    ['+222 46 12 34 56', 'MR'],
    ['46 12 34 5', 'MR'],  // a digit short
    ['46 12 34 56 7', 'MR'],  // too long
    ['+253 77 12 34 56', 'MR'],  // a Djiboutian mobile is not from Mauritania
    ['010 2345 6789', 'EG'],  // Vodafone
    ['011 2345 6789', 'EG'],  // Etisalat
    ['012 2345 6789', 'EG'],  // Orange
    ['015 5234 5678', 'EG'],  // TE
    ['02 2735 1234', 'EG'],  // a Cairo landline
    ['016 2345 6789', 'EG'],  // not a valid range
    ['+20 10 2345 6789', 'EG'],
    ['+20 010 2345 6789', 'EG'],  // the trunk 0 kept after +20
    ['10 2345 6789', 'EG'],  // without the trunk 0
    ['010 2345 678', 'EG'],  // a digit short
    ['010 2345 67890', 'EG'],  // too long
    ['+222 46 12 34 56', 'EG'],  // a Mauritanian mobile is not from Egypt
    ['0612 34 56 78', 'MA'],  // Orange
    ['0661 23 45 67', 'MA'],  // Maroc Telecom
    ['0626 12 34 56', 'MA'],  // Inwi
    ['0692 12 34 56', 'MA'],  // Al Hourria Telecom
    ['0522 27 12 34', 'MA'],  // a Casablanca landline
    ['0685 12 34 56', 'MA'],  // not a valid range
    ['+212 661 23 45 67', 'MA'],
    ['+212 0661 23 45 67', 'MA'],  // the trunk 0 kept after +212
    ['661 23 45 67', 'MA'],  // without the trunk 0
    ['0661 23 45 6', 'MA'],  // a digit short
    ['0661 23 45 678', 'MA'],  // too long
    ['+20 10 2345 6789', 'MA'],  // an Egyptian mobile is not from Morocco
    ['22 345 678', 'TN'],  // Ooredoo
    ['52 345 678', 'TN'],  // Orange
    ['98 345 678', 'TN'],  // Tunisie Telecom
    ['45 123 456', 'TN'],  // Watany Ettisalat
    ['46 123 456', 'TN'],  // Ooredoo, next to Watany Ettisalat
    ['71 234 567', 'TN'],  // a Tunis landline
    ['62 345 678', 'TN'],  // not a valid range
    ['+216 22 345 678', 'TN'],
    ['022 345 678', 'TN'],  // Tunisia has no trunk 0
    ['22 345 67', 'TN'],  // a digit short
    ['22 345 6789', 'TN'],  // too long
    ['+212 661 23 45 67', 'TN'],  // a Moroccan mobile is not from Tunisia
    ['0661 23 45 67', 'DZ'],  // Mobilis
    ['0770 12 34 56', 'DZ'],  // Djezzy
    ['0555 12 34 56', 'DZ'],  // Ooredoo
    ['021 23 45 67', 'DZ'],  // an Algiers landline
    ['0743 12 34 56', 'DZ'],  // not a valid range
    ['+213 661 23 45 67', 'DZ'],
    ['+213 0661 23 45 67', 'DZ'],  // the trunk 0 kept after +213
    ['661 23 45 67', 'DZ'],  // without the trunk 0
    ['0661 23 45 6', 'DZ'],  // a digit short
    ['0661 23 45 678', 'DZ'],  // too long
    ['+216 22 345 678', 'DZ'],  // a Tunisian mobile is not from Algeria
    ['091 234 5670', 'LY'],  // Al-Madar
    ['092 345 6780', 'LY'],  // Libyana
    ['093 456 7890', 'LY'],  // Al-Madar's second range
    ['094 567 8901', 'LY'],  // Libyana's second range
    ['095 678 9012', 'LY'],  // Libya Telecom & Technology
    ['021 234 5670', 'LY'],  // a Tripoli landline
    ['097 123 4567', 'LY'],  // not a valid range
    ['+218 91 234 5670', 'LY'],
    ['+218 091 234 5670', 'LY'],  // the trunk 0 kept after +218
    ['91 234 5670', 'LY'],  // without the trunk 0
    ['091 234 567', 'LY'],  // a digit short
    ['091 234 56701', 'LY'],  // too long
    ['+213 661 23 45 67', 'LY'],  // an Algerian mobile is not from Libya
    ['091 234 5670', 'SD'],  // Zain
    ['096 345 6780', 'SD'],  // Zain's 096 range
    ['092 345 6780', 'SD'],  // MTN
    ['099 456 7890', 'SD'],  // MTN's 099 range
    ['012 345 6780', 'SD'],  // Sudatel
    ['095 678 9012', 'SD'],  // Network of The World Ltd
    ['0183 234 567', 'SD'],  // a Khartoum landline
    ['094 567 8901', 'SD'],  // not a valid range
    ['+249 91 234 5670', 'SD'],
    ['+249 091 234 5670', 'SD'],  // the trunk 0 kept after +249
    ['91 234 5670', 'SD'],  // without the trunk 0
    ['091 234 567', 'SD'],  // a digit short
    ['091 234 56701', 'SD'],  // too long
    ['+218 91 234 5670', 'SD'],  // a Libyan mobile is not from Sudan
    ['912 345 670', 'AO'],  // Movicel: no trunk 0 in Angola
    ['991 234 567', 'AO'],  // Movicel's 99 range
    ['924 567 890', 'AO'],  // UNITEL
    ['972 345 678', 'AO'],  // UNITEL's 97 range
    ['951 234 567', 'AO'],  // Africell
    ['962 345 678', 'AO'],  // Africell's 96 range
    ['222 345 678', 'AO'],  // a Luanda landline
    ['981 234 567', 'AO'],  // not a valid range
    ['+244 924 567 890', 'AO'],
    ['0924 567 890', 'AO'],  // a trunk 0 Angola doesn't use
    ['924 567 89', 'AO'],  // a digit short
    ['924 567 8901', 'AO'],  // too long
    ['+249 91 234 5670', 'AO'],  // a Sudanese mobile is not Angolan
    ['081 234 5670', 'NA'],  // MTC
    ['082 345 6780', 'NA'],  // Telecom Namibia
    ['060 234 5670', 'NA'],  // Telecom Namibia's 060 range
    ['084 567 8901', 'NA'],  // MTN
    ['085 678 9012', 'NA'],  // TN Mobile
    ['061 234 567', 'NA'],  // a Windhoek landline
    ['089 123 4567', 'NA'],  // not a valid range
    ['+264 81 234 5670', 'NA'],
    ['+264 081 234 5670', 'NA'],  // the trunk 0 kept after +264
    ['81 234 5670', 'NA'],  // without the trunk 0
    ['081 234 567', 'NA'],  // a digit short
    ['081 234 56701', 'NA'],  // too long
    ['+244 924 567 890', 'NA'],  // an Angolan mobile is not Namibian
    ['991 23 45', 'CV'],  // CVMOVEL
    ['591 23 45', 'CV'],  // CVMOVEL's 59 range
    ['361 23 45', 'CV'],  // CVMOVEL's 36 range
    ['912 34 56', 'CV'],  // T+
    ['521 23 45', 'CV'],  // T+'s 52 range
    ['941 23 45', 'CV'],  // a mobile range with no carrier listed
    ['261 23 45', 'CV'],  // a Praia landline
    ['611 23 45', 'CV'],  // not a valid range
    ['+238 991 23 45', 'CV'],
    ['0991 23 45', 'CV'],  // Cabo Verde has no trunk 0
    ['991 23 4', 'CV'],  // a digit short
    ['991 23 456', 'CV'],  // too long
    ['+264 81 234 5670', 'CV'],  // a Namibian mobile is not Cabo Verdean
    ['955 123 456', 'GW'],  // Orange
    ['951 234 567', 'GW'],  // Orange's 951 range
    ['966 123 456', 'GW'],  // Spacetel
    ['969 123 456', 'GW'],  // Spacetel's 969 range
    ['977 123 456', 'GW'],  // Guinetel
    ['967 123 456', 'GW'],  // not a valid range, though 96 is Spacetel's
    ['443 212 345', 'GW'],  // a landline
    ['+245 955 123 456', 'GW'],
    ['0955 123 456', 'GW'],  // Guinea-Bissau has no trunk 0
    ['955 1234', 'GW'],  // a mobile number of the landline length
    ['955 123 45', 'GW'],  // a digit short
    ['955 123 4567', 'GW'],  // too long
    ['+238 991 23 45', 'GW'],  // a Cabo Verdean mobile is not Bissau-Guinean
    ['981 2346', 'ST'],  // CSTmovel
    ['991 2345', 'ST'],  // CSTmovel's 99 range
    ['905 1234', 'ST'],  // Unitel
    ['900 5123', 'ST'],  // the first Unitel numbers in use
    ['900 4123', 'ST'],  // just below them, not valid
    ['911 2345', 'ST'],  // not a valid range
    ['222 1235', 'ST'],  // a landline
    ['+239 981 2346', 'ST'],
    ['0981 2346', 'ST'],  // Sao Tome has no trunk 0
    ['981 234', 'ST'],  // a digit short
    ['981 23467', 'ST'],  // too long
    ['+245 955 123 456', 'ST'],  // a Bissau-Guinean mobile is not Sao Tomean
    ['5257 1234', 'MU'],  // Cellplus
    ['5730 1234', 'MU'],  // Emtel
    ['5278 1234', 'MU'],  // MTML
    ['7001 2345', 'MU'],  // Cellplus's 700 range
    ['7311 2345', 'MU'],  // MTML's 731 range
    ['5423 4567', 'MU'],  // Emtel
    ['5424 1234', 'MU'],  // a gap in Emtel's 54 range, not valid
    ['5441 2345', 'MU'],  // a range shared by mobiles and landlines
    ['201 2345', 'MU'],  // a landline
    ['+230 5257 1234', 'MU'],
    ['05257 1234', 'MU'],  // Mauritius has no trunk 0
    ['525 7123', 'MU'],  // a digit short
    ['5257 12345', 'MU'],  // too long
    ['+239 981 2346', 'MU'],  // a Sao Tomean mobile is not Mauritian
    ['2 512 346', 'SC'],  // Cable & Wireless (CWS)
    ['2 612 345', 'SC'],  // Cable & Wireless (CWS)
    ['2 712 345', 'SC'],  // Airtel
    ['2 812 345', 'SC'],  // Airtel
    ['2 112 345', 'SC'],  // Intelvision
    ['2 212 345', 'SC'],  // Intelvision
    ['2 312 345', 'SC'],  // not a valid range
    ['4 321 234', 'SC'],  // a landline
    ['+248 2 712 345', 'SC'],
    ['02 712 345', 'SC'],  // Seychelles has no trunk 0
    ['271 234', 'SC'],  // a digit short
    ['2 712 3456', 'SC'],  // too long
    ['+230 5257 1234', 'SC'],  // a Mauritian mobile is not Seychellois
    ['07 123 457', 'ER'],  // EriTel
    ['7 123 457', 'ER'],  // without the trunk 0
    ['07 654 321', 'ER'],  // EriTel
    ['0171 1234', 'ER'],  // EriTel's 171 range
    ['0174 1234', 'ER'],  // just past 171 to 173, not valid
    ['01 112 345', 'ER'],  // a landline in Asmara
    ['08 370 363', 'ER'],  // a landline
    ['+291 7 123 457', 'ER'],
    ['+291 07 123 457', 'ER'],  // the trunk 0 kept after the country code
    ['07 123 45', 'ER'],  // a digit short
    ['07 123 4578', 'ER'],  // too long
    ['+248 2 712 345', 'ER'],  // a Seychellois mobile is not Eritrean
    ['0803 123 4567', 'NG'],  // MTN
    ['803 123 4567', 'NG'],  // without the trunk 0
    ['0913 123 4567', 'NG'],  // MTN
    ['0702 512 3456', 'NG'],  // MTN's part of 0702
    ['0802 345 6789', 'NG'],  // Airtel
    ['0911 234 5678', 'NG'],  // Airtel
    ['0805 123 4567', 'NG'],  // Glo
    ['0915 123 4567', 'NG'],  // Glo
    ['0809 123 4567', 'NG'],  // 9mobile
    ['0914 123 4567', 'NG'],  // a mobile range with no carrier in the data
    ['0917 123 4567', 'NG'],  // just past 0910 to 0916, not valid
    ['0201 234 5678', 'NG'],  // a landline in Lagos, as long as a mobile
    ['+234 803 123 4567', 'NG'],
    ['+234 0803 123 4567', 'NG'],  // the trunk 0 kept after the country code
    ['0803 123 456', 'NG'],  // a digit short
    ['0803 123 45678', 'NG'],  // a digit too many
    ['+291 7 123 457', 'NG'],  // an Eritrean mobile is not Nigerian
    ['082 345 6789', 'ZA'],  // Vodacom
    ['82 345 6789', 'ZA'],  // without the trunk 0
    ['072 345 6789', 'ZA'],  // Vodacom
    ['083 456 7890', 'ZA'],  // MTN
    ['078 345 6789', 'ZA'],  // MTN
    ['084 567 8901', 'ZA'],  // Cell C
    ['061 234 5678', 'ZA'],  // Cell C
    ['067 234 5678', 'ZA'],  // Telkom Mobile, before its Vodacom part
    ['067 345 6789', 'ZA'],  // Vodacom's part of 067
    ['050 345 6789', 'ZA'],  // just past 0500 to 0502, not valid
    ['011 234 5678', 'ZA'],  // a landline in Johannesburg, as long as a mobile
    ['+27 82 345 6789', 'ZA'],
    ['+27 082 345 6789', 'ZA'],  // the trunk 0 kept after the country code
    ['082 345 678', 'ZA'],  // a digit short, but Google allows short 081 to 084 numbers
    ['072 345 678', 'ZA'],  // a digit short
    ['082 345 67890', 'ZA'],  // a digit too many
    ['+234 803 123 4567', 'ZA'],  // a Nigerian mobile is not South African
    // Numbers without + that start with their own country's calling code: it is only taken off when
    // what is left fits the country's numbers and the whole number doesn't.
    ['278175404', 'ZA'],  // a landline: 27 is an area code here, not the calling code
    ['27 82 345 6789', 'ZA'],  // here 27 is the calling code
    ['244 421 864', 'AO'],  // Angola, a whole number of a range no one has
    ['264 170 860', 'NA'],  // Namibia, the same
    ['47 03 42 51', 'NO'],  // a whole Norwegian mobile that starts with 47
    ['47 03 42 51 ext. 12', 'NO'],
    ['50241182', 'GT'],  // a whole Guatemalan mobile that starts with 502
    ['244 743 388 642', 'AO'],  // Angola's calling code before a whole number of a range no one has
    ['234 523 408 9717', 'NG'],  // Nigeria's calling code before a number of no range
    ['0023168362', 'LR'],  // Liberia's code after 00, then too few digits
    ['00218744841', 'LY'],  // Libya's, the same
    ['002 7 82 345 6789', 'ZA'],  // 00 and South Africa's code, spaced oddly
    ['013 1234 5678', 'BD'],  // Grameenphone
    ['017 1234 5678', 'BD'],  // Grameenphone
    ['014 1234 5678', 'BD'],  // Banglalink
    ['019 1234 5678', 'BD'],  // Banglalink
    ['015 1234 5678', 'BD'],  // Teletalk
    ['016 1234 5678', 'BD'],  // Robi
    ['018 1234 5678', 'BD'],  // Robi
    ['011 1234 5678', 'BD'],  // Citycell, closed but still in Google's data
    ['17 1234 5678', 'BD'],  // without the trunk 0
    ['012 1234 5678', 'BD'],  // a range no one has
    ['010 1234 5678', 'BD'],  // a range no one has
    ['02 5566 7788', 'BD'],  // a landline in Dhaka
    ['+880 17 1234 5678', 'BD'],
    ['+880 017 1234 5678', 'BD'],  // the trunk 0 kept after the country code
    ['880 17 1234 5678', 'BD'],  // the calling code without +
    ['017 1234 567', 'BD'],  // a digit short
    ['017 1234 56789', 'BD'],  // a digit too many, as in a Rocket account number
    ['+27 82 345 6789', 'BD'],  // a South African mobile is not Bangladeshi
    ['0300 1234567', 'PK'],  // Jazz
    ['0321 1234567', 'PK'],  // Jazz
    ['0391 1234567', 'PK'],  // Jazz
    ['0311 1234567', 'PK'],  // Zong
    ['0370 1234567', 'PK'],  // Zong
    ['0333 1234567', 'PK'],  // Ufone
    ['0345 1234567', 'PK'],  // Telenor
    ['0355 1234567', 'PK'],  // Special Communications Organization
    ['0364 1234567', 'PK'],  // Instaphone
    ['300 1234567', 'PK'],  // without the trunk 0
    ['0338 1234567', 'PK'],  // a range no one has
    ['0380 1234567', 'PK'],  // a range no one has
    ['021 34567890', 'PK'],  // a landline in Karachi
    ['+92 300 1234567', 'PK'],
    ['+92 0300 1234567', 'PK'],  // the trunk 0 kept after the country code
    ['92 300 1234567', 'PK'],  // the calling code without +
    ['0300 123456', 'PK'],  // a digit short
    ['0300 12345678', 'PK'],  // a digit too many
    ['+880 17 1234 5678', 'PK'],  // a Bangladeshi mobile is not Pakistani
    ['070 123 4567', 'LK'],  // Mobitel
    ['071 234 5678', 'LK'],  // Mobitel
    ['072 234 5678', 'LK'],  // Etisalat
    ['074 012 3456', 'LK'],  // Dialog
    ['076 234 5678', 'LK'],  // Dialog
    ['077 234 5678', 'LK'],  // Dialog
    ['075 234 5678', 'LK'],  // Airtel
    ['078 234 5678', 'LK'],  // Hutch
    ['77 234 5678', 'LK'],  // without the trunk 0
    ['073 234 5678', 'LK'],  // a range no one has
    ['074 512 3456', 'LK'],  // 074 is only in use up to 0744
    ['079 234 5678', 'LK'],  // a range no one has
    ['011 234 5678', 'LK'],  // a landline in Colombo
    ['+94 77 234 5678', 'LK'],
    ['+94 077 234 5678', 'LK'],  // the trunk 0 kept after the country code
    ['94 77 234 5678', 'LK'],  // the calling code without +
    ['077 234 567', 'LK'],  // a digit short
    ['077 234 56789', 'LK'],  // a digit too many
    ['+92 300 1234567', 'LK'],  // a Pakistani mobile is not Sri Lankan
    ['980 1234567', 'NP'],  // NCell
    ['971 1234567', 'NP'],  // NCell
    ['984 1234567', 'NP'],  // Nepal Telecom
    ['976 1234567', 'NP'],  // Nepal Telecom
    ['974 1234567', 'NP'],  // NDCL
    ['961 1234567', 'NP'],  // Smart Telecom
    ['988 1234567', 'NP'],  // Smart Telecom
    ['972 1234567', 'NP'],  // UTL
    ['960 1234567', 'NP'],  // STM Telecom
    ['963 1234567', 'NP'],  // NSTPL
    ['0984 1234567', 'NP'],  // with a trunk 0
    ['973 1234567', 'NP'],  // a range no one has
    ['983 1234567', 'NP'],  // a range no one has
    ['01 4123456', 'NP'],  // a landline in Kathmandu
    ['+977 984 1234567', 'NP'],
    ['+977 0984 1234567', 'NP'],  // a trunk 0 after the country code
    ['977 984 1234567', 'NP'],  // the calling code without +
    ['984 123456', 'NP'],  // a digit short
    ['984 12345678', 'NP'],  // a digit too many
    ['+94 77 234 5678', 'NP'],  // a Sri Lankan mobile is not Nepali
    ['17 123456', 'BT'],  // B-Mobile of Bhutan Telecom
    ['16 123456', 'BT'],  // B-Mobile of Bhutan Telecom
    ['77 123456', 'BT'],  // TashiCell of Tashi InfoComm
    ['87 123456', 'BT'],  // TashiCell of Tashi InfoComm
    ['18 123456', 'BT'],  // a range no one has
    ['76 123456', 'BT'],  // a range no one has
    ['02 343434', 'BT'],  // a landline in Thimphu, with a 0 in front
    ['2 343434', 'BT'],  // a landline in Thimphu
    ['+975 17 123456', 'BT'],
    ['+975 2 343434', 'BT'],  // a landline in Thimphu, with the calling code
    ['975 77 123456', 'BT'],  // the calling code without +
    ['017 123456', 'BT'],  // a 0 in front
    ['17 12345', 'BT'],  // a digit short
    ['17 1234567', 'BT'],  // a digit too many
    ['+977 984 1234567', 'BT'],  // a Nepali mobile is not Bhutanese
    ['771 2345', 'MV'],  // Dhiraagu
    ['791 2345', 'MV'],  // Dhiraagu
    ['911 2345', 'MV'],  // Ooredoo
    ['961 2345', 'MV'],  // Ooredoo
    ['464 1234', 'MV'],  // a mobile range with no carrier
    ['466 1234', 'MV'],  // a mobile range with no carrier
    ['465 1234', 'MV'],  // a range no one has
    ['811 2345', 'MV'],  // a range no one has
    ['332 1234', 'MV'],  // a landline in Male
    ['+960 771 2345', 'MV'],
    ['+960 332 1234', 'MV'],  // a landline, with the calling code
    ['960 911 2345', 'MV'],  // the calling code without +
    ['960 2345', 'MV'],  // an Ooredoo number that starts like the calling code
    ['0771 2345', 'MV'],  // a 0 in front
    ['771 234', 'MV'],  // a digit short
    ['771 23456', 'MV'],  // a digit too many
    ['+975 17 123456', 'MV'],  // a Bhutanese mobile is not Maldivian
    ['070 123 4567', 'AF'],  // AWCC
    ['071 123 4567', 'AF'],  // AWCC
    ['072 123 4567', 'AF'],  // Roshan
    ['079 123 4567', 'AF'],  // Roshan
    ['073 123 4567', 'AF'],  // Etisalat
    ['078 123 4567', 'AF'],  // Etisalat
    ['076 123 4567', 'AF'],  // ATOMA, formerly MTN
    ['077 123 4567', 'AF'],  // ATOMA
    ['075 123 4567', 'AF'],  // Afghan Telecom
    ['074 412 3456', 'AF'],  // Afghan Telecom
    ['074 012 3456', 'AF'],  // a mobile range with no carrier
    ['020 230 1234', 'AF'],  // a landline in Kabul
    ['+93 70 123 4567', 'AF'],
    ['93 70 123 4567', 'AF'],  // the calling code without +
    ['+93 070 123 4567', 'AF'],  // the calling code and the 0
    ['70 123 4567', 'AF'],  // without the 0
    ['080 123 4567', 'AF'],  // a range no one has
    ['070 123 456', 'AF'],  // a digit short
    ['070 123 45678', 'AF'],  // a digit too many
    ['+960 771 2345', 'AF'],  // a Maldivian mobile is not Afghan
    ['98100 12345', 'IN'],  // Airtel
    ['98200 12345', 'IN'],  // Vodafone
    ['70000 12345', 'IN'],  // Reliance Jio
    ['62820 12345', 'IN'],  // Reliance Jio
    ['94400 12345', 'IN'],  // BSNL
    ['+91 98100 12345', 'IN'],
    ['098100 12345', 'IN'],  // with the 0 for long distance
    ['919810012345', 'IN'],  // the calling code without +
    ['91234 56789', 'IN'],  // a mobile that starts like the calling code
    ['9198765432', 'IN'],  // another, without a space
    ['91 91234 56789', 'IN'],  // the calling code, then a mobile that starts with 91
    ['011 2345 6789', 'IN'],  // a landline in Delhi
    ['022 2345 6789', 'IN'],  // a landline in Mumbai
    ['1800 123 4567', 'IN'],  // a toll-free number
    ['00000 12345', 'IN'],  // zeros in front, too few digits after them
    ['98100 1234', 'IN'],  // a digit short
    ['98100 123456', 'IN'],  // a digit too many
    ['+93 70 123 4567', 'IN'],  // an Afghan mobile is not Indian
    ['0918 345 6789', 'IR'],  // MCI
    ['0991 123 4567', 'IR'],  // MCI
    ['0935 123 4567', 'IR'],  // Irancell
    ['0901 234 5678', 'IR'],  // Irancell
    ['0920 123 4567', 'IR'],  // Rightel
    ['0998 123 4567', 'IR'],  // Rightel
    ['0934 123 4567', 'IR'],  // TeleKish
    ['0931 123 4567', 'IR'],  // MTCE
    ['912 345 6789', 'IR'],  // without the 0
    ['+98 912 345 6789', 'IR'],
    ['98 912 345 6789', 'IR'],  // the calling code without +
    ['980 123 4567', 'IR'],  // starts like the calling code
    ['0941 123 4567', 'IR'],  // a range no one has
    ['021 8834 5678', 'IR'],  // a landline in Tehran
    ['0912 345 678', 'IR'],  // a digit short
    ['0912 345 67890', 'IR'],  // a digit too many
    ['+91 98100 12345', 'IR'],  // an Indian mobile is not Iranian
    ['012 345 678', 'KH'],  // Cellcard
    ['012 345 6789', 'KH'],  // Cellcard, a longer number
    ['097 123 4567', 'KH'],  // Metfone
    ['071 234 5678', 'KH'],  // Metfone
    ['060 234 567', 'KH'],  // Metfone, a shorter number
    ['010 234 567', 'KH'],  // Smart
    ['096 234 5678', 'KH'],  // Smart
    ['018 234 567', 'KH'],  // Seatel
    ['019 234 567', 'KH'],  // a mobile Google gives no carrier for
    ['10 234 567', 'KH'],  // without the 0
    ['+855 97 123 4567', 'KH'],
    ['855 97 123 4567', 'KH'],  // the calling code without +
    ['85 523 456', 'KH'],  // a mobile that starts like the calling code
    ['023 234 567', 'KH'],  // a landline in Phnom Penh
    ['010 234 5678', 'KH'],  // a digit too many for Smart, but not for others
    ['010 234 56', 'KH'],  // a digit short
    ['097 123 45678', 'KH'],  // a digit too many
    ['+98 912 345 6789', 'KH'],  // an Iranian mobile is not Cambodian
    ['0812-3456-7890', 'ID'],  // Telkomsel
    ['0812 3456 789', 'ID'],  // Telkomsel, a shorter number
    ['0812 3456 78901', 'ID'],  // Telkomsel, the longest a number can be
    ['0815 1234 5678', 'ID'],  // Indosat Ooredoo Hutchison
    ['0896 1234 5678', 'ID'],  // Indosat Ooredoo Hutchison, once Hutchison's 3
    ['0817 1234 567', 'ID'],  // XL
    ['0859 1234 5678', 'ID'],  // XL
    ['0831 1234 5678', 'ID'],  // AXIS
    ['0881 1234 5678', 'ID'],  // Smartfren
    ['0861 1234 5678', 'ID'],  // a mobile Google gives no carrier for
    ['812 3456 7890', 'ID'],  // without the 0
    ['+62 812 3456 7890', 'ID'],
    ['62 812 3456 7890', 'ID'],  // the calling code without +
    ['0628 1234 5678', 'ID'],  // a landline that starts like the calling code
    ['021 2345 6789', 'ID'],  // a landline in Jakarta
    ['0800 123 4567', 'ID'],  // a toll-free number
    ['0841 1234 5678', 'ID'],  // a range no one has yet
    ['0812 345 67', 'ID'],  // a digit short
    ['0812 3456 789012', 'ID'],  // a digit too many
    ['+855 97 123 4567', 'ID'],  // a Cambodian mobile is not Indonesian
    ['+62 00812 345 678', 'ID'],  // an extra 0: only one dialling 0 comes off
    ['00712 345 678', 'KE'],  // an extra 0
    ['+254 00712 345 678', 'KE'],
    ['+44 007400 123456', 'GB'],  // an extra 0
    ['0712 345 678', 'KE'],  // one 0 comes off
    ['+93 00023164878', 'AF'],  // too many digits with one 0 off
    ['08099730282', 'AX'],  // taking the 0 off leaves no number of the Åland Islands
    ['+1 112642353880', 'AI'],  // 1 is the dialling prefix there, and comes off once
    ['1 1684 622 1070', 'AS'],  // the dialling 1 and the calling code
    ['+1 16846221070', 'AS'],  // the dialling 1 after the calling code
    ['0011960491636', 'BR'],  // Brazil's 0 can come with a carrier code
    ['0 15 11 960491636', 'BR'],  // the 0 and a carrier code
    ['12646700708', 'AI'],  // starts like Anguilla's numbers, but isn't one
    ['+358 9727167954', 'AX'],  // starts like Finland's numbers, but isn't one
    ['00629', 'AC'],  // 00 calls abroad, and too little follows it
    ['+254712-345678', 'KE'],  // the calling code against the number
    ['00800 1234 5320', 'AT'],  // an international freephone number, which has no country
    ['020 5512 3456', 'LA'],  // Lao Telecom
    ['020 7712 3456', 'LA'],  // Lao Telecom
    ['020 9912 3456', 'LA'],  // Unitel
    ['020 2234 5678', 'LA'],  // ETL
    ['020 8812 3456', 'LA'],  // Best Telecom
    ['030 5123 456', 'LA'],  // Lao Telecom, a shorter number
    ['030 9123 456', 'LA'],  // Unitel
    ['030 2123 456', 'LA'],  // ETL
    ['20 5512 3456', 'LA'],  // without the 0
    ['+856 20 5512 3456', 'LA'],
    ['856 20 5512 3456', 'LA'],  // the calling code without +
    ['020 6612 3456', 'LA'],  // a range no one has yet
    ['5512 3456', 'LA'],  // without 020
    ['021 212 345', 'LA'],  // a landline in Vientiane
    ['020 5512 345', 'LA'],  // a digit short
    ['030 5123 45', 'LA'],  // a digit short
    ['020 5512 34567', 'LA'],  // a digit too many
    ['030 5123 4567', 'LA'],  // a digit too many
    ['+66 81 234 5678', 'LA'],  // a Thai mobile is not Lao
    ['012-345 6789', 'MY'],  // Maxis
    ['013-345 6789', 'MY'],  // Celcom
    ['014-345 6789', 'MY'],  // DiGi
    ['018-345 6789', 'MY'],  // YTL
    ['018-901 2345', 'MY'],  // U Mobile
    ['011-1234 5678', 'MY'],  // Maxis, a longer number
    ['011-5678 1234', 'MY'],  // XOX
    ['12-345 6789', 'MY'],  // without the 0
    ['+60 12-345 6789', 'MY'],
    ['60123456789', 'MY'],  // the calling code without +
    ['015-4600 1234', 'MY'],  // an internet phone number, not a mobile
    ['015-345 6789', 'MY'],  // a range no one has yet
    ['03-2345 6789', 'MY'],  // a landline in Kuala Lumpur
    ['1800 88 1234', 'MY'],  // a toll-free number
    ['012-345 678', 'MY'],  // a digit short
    ['012-345 67890', 'MY'],  // a digit too many, as long as a number starting 011
    ['011-1234 567', 'MY'],  // a digit short
    ['011-1234 56789', 'MY'],  // a digit too many
    ['+65 9123 4567', 'MY'],  // a Singaporean mobile is not Malaysian
    ['09 250 123 456', 'MM'],  // MPT
    ['09 501 2345', 'MM'],  // MPT, a shorter number
    ['09 3012 3456', 'MM'],  // MPT, a number of middle length
    ['09 7812 34567', 'MM'],  // Telenor
    ['09 6512 34567', 'MM'],  // Mytel
    ['09 612 3456', 'MM'],  // Mytel, a shorter number
    ['09 9612 34567', 'MM'],  // Ooredoo
    ['09 8012 345', 'MM'],  // a mobile range with no network named
    ['9 7812 34567', 'MM'],  // without the 0
    ['+95 9 7812 34567', 'MM'],
    ['959781234567', 'MM'],  // the calling code without +
    ['01 234 567', 'MM'],  // a landline in Yangon
    ['09 7812 3456', 'MM'],  // a digit short
    ['09 7812 345678', 'MM'],  // a digit too many
    ['09 4212 3456', 'MM'],  // an MPT range, a digit short
    ['09 1234 5678', 'MM'],  // a range no one has
    ['+66 81 234 5678', 'MM'],  // a Thai mobile is not from Myanmar
    ['0917 123 4567', 'PH'],  // Globe
    ['0918 123 4567', 'PH'],  // Smart
    ['0991 123 4567', 'PH'],  // Dito
    ['0895 123 4567', 'PH'],  // Dito, a number starting 08
    ['0973 123 4567', 'PH'],  // a mobile range with no network named
    ['917 123 4567', 'PH'],  // without the 0
    ['+63 917 123 4567', 'PH'],
    ['639171234567', 'PH'],  // the calling code without +
    ['02 8123 4567', 'PH'],  // a landline in Metro Manila
    ['032 234 5678', 'PH'],  // a landline in Cebu
    ['1800 1234 5678', 'PH'],  // a toll-free number
    ['0917 123 456', 'PH'],  // a digit short
    ['0917 123 45678', 'PH'],  // a digit too many
    ['0900 123 4567', 'PH'],  // a range no one has
    ['+65 9123 4567', 'PH'],  // a Singaporean mobile is not Philippine
    ['9123 4567', 'SG'],  // SingTel
    ['8212 3456', 'SG'],  // M1
    ['8112 3456', 'SG'],  // StarHub
    ['8912 3456', 'SG'],  // Simba
    ['9312 3456', 'SG'],  // a mobile range with no network named
    ['8000 1234', 'SG'],  // a range no one has
    ['+65 9123 4567', 'SG'],
    ['6591234567', 'SG'],  // the calling code without +
    ['6123 4567', 'SG'],  // a landline
    ['3123 4567', 'SG'],  // an internet phone number
    ['1800 123 4567', 'SG'],  // a toll-free number
    ['9123 456', 'SG'],  // a digit short
    ['9123 45678', 'SG'],  // a digit too many
    ['+60 12-345 6789', 'SG'],  // a Malaysian mobile is not Singaporean
    ['081 234 5678', 'TH'],  // True Move
    ['086 234 5678', 'TH'],  // AIS
    ['065 234 5678', 'TH'],  // DTAC
    ['064 234 5678', 'TH'],  // Penguin SIM
    ['060 234 5678', 'TH'],  // an internet phone number, not a mobile
    ['81 234 5678', 'TH'],  // without the 0
    ['+66 81 234 5678', 'TH'],
    ['66812345678', 'TH'],  // the calling code without +
    ['02 123 4567', 'TH'],  // a landline in Bangkok
    ['053 123 456', 'TH'],  // a landline in Chiang Mai
    ['1800 123 456', 'TH'],  // a toll-free number
    ['081 234 567', 'TH'],  // a digit short
    ['081 234 56789', 'TH'],  // a digit too many
    ['+95 9 7812 34567', 'TH'],  // a Myanmar mobile is not Thai
    ['0981 234 567', 'VN'],  // Viettel
    ['0912 345 678', 'VN'],  // Vinaphone
    ['0701 234 567', 'VN'],  // MobiFone
    ['0561 234 567', 'VN'],  // Vietnamobile
    ['0591 234 567', 'VN'],  // G-Mobile
    ['0991 234 567', 'VN'],  // a mobile with no carrier named
    ['0521 234 567', 'VN'],  // not a range in use
    ['912 345 678', 'VN'],  // without the 0
    ['+84 91 234 5678', 'VN'],
    ['84912345678', 'VN'],  // the calling code without +
    ['028 3812 3456', 'VN'],  // a landline in Ho Chi Minh City
    ['1800 1234', 'VN'],  // a toll-free number
    ['091 234 567', 'VN'],  // a digit short
    ['0912 345 6789', 'VN'],  // a digit too many
    ['+66 81 234 5678', 'VN'],  // a Thai mobile is not Vietnamese
    ['7721 2345', 'TL'],  // Timor Telecom
    ['7312 3456', 'TL'],  // Telkomcel
    ['7612 3456', 'TL'],  // Viettel (Telemor brand)
    ['7912 3456', 'TL'],  // not a range in use
    ['+670 7612 3456', 'TL'],
    ['67076123456', 'TL'],  // the calling code without +
    ['331 2345', 'TL'],  // a landline
    ['7612 345', 'TL'],  // a digit short
    ['7612 34567', 'TL'],  // a digit too many
    ['+62 812 3456 7890', 'TL'],  // an Indonesian mobile is not from Timor-Leste
    ['712 3456', 'BN'],  // UNN
    ['871 2345', 'BN'],  // UNN
    ['700 1234', 'BN'],  // a mobile with no carrier named
    ['+673 712 3456', 'BN'],
    ['6737123456', 'BN'],  // the calling code without +
    ['212 3456', 'BN'],  // a landline
    ['912 3456', 'BN'],  // not a number in use
    ['712 345', 'BN'],  // a digit short
    ['712 34567', 'BN'],  // a digit too many
    ['+60 12-345 6789', 'BN'],  // a Malaysian mobile is not from Brunei
    ['0780 123 4567', 'IQ'],  // Zain
    ['0790 123 4567', 'IQ'],  // Zain
    ['0770 123 4567', 'IQ'],  // Asiacell
    ['0750 123 4567', 'IQ'],  // Korek
    ['0760 123 4567', 'IQ'],  // Omnnea
    ['0740 123 4567', 'IQ'],  // Itisaluna
    ['0730 123 4567', 'IQ'],  // ITPC
    ['780 123 4567', 'IQ'],  // without the 0
    ['+964 780 123 4567', 'IQ'],
    ['9647801234567', 'IQ'],  // the calling code without +
    ['01 712 3456', 'IQ'],  // a landline in Baghdad
    ['0780 123 456', 'IQ'],  // a digit short
    ['0780 123 45678', 'IQ'],  // a digit too many
    ['+98 912 345 6789', 'IQ'],  // an Iranian mobile is not Iraqi
    ['079 123 4567', 'JO'],  // Zain JO
    ['072 123 4567', 'JO'],  // Zain JO
    ['078 123 4567', 'JO'],  // Umniah
    ['077 123 4567', 'JO'],  // Orange
    ['075 123 4567', 'JO'],  // not given to a network
    ['79 123 4567', 'JO'],  // without the 0
    ['+962 79 123 4567', 'JO'],
    ['962791234567', 'JO'],  // the calling code without +
    ['06 412 3456', 'JO'],  // a landline in Amman
    ['079 123 456', 'JO'],  // a digit short
    ['079 123 45678', 'JO'],  // a digit too many
    ['+966 50 123 4567', 'JO'],  // a Saudi mobile is not Jordanian
    ['059 123 4567', 'PS'],  // Palestine Cellular Communications (Jawwal)
    ['056 987 6543', 'PS'],  // Ooredoo Group
    ['052 123 4567', 'PS'],  // not given to a network
    ['59 123 4567', 'PS'],  // without the 0
    ['+970 59 123 4567', 'PS'],
    ['970591234567', 'PS'],  // the calling code without +
    ['02 241 2345', 'PS'],  // a landline
    ['059 123 456', 'PS'],  // a digit short
    ['059 123 45678', 'PS'],  // a digit too many
    ['+972 50 123 4567', 'PS'],  // an Israeli mobile is not Palestinian
    ['3312 3456', 'QA'],  // ooredoo
    ['5512 3456', 'QA'],  // ooredoo
    ['6612 3456', 'QA'],  // ooredoo
    ['7712 3456', 'QA'],  // Vodafone
    ['3112 3456', 'QA'],  // Vodafone
    ['3812 3456', 'QA'],  // a mobile with no network named
    ['+974 3312 3456', 'QA'],
    ['97433123456', 'QA'],  // the calling code without +
    ['4412 3456', 'QA'],  // a landline
    ['3312 345', 'QA'],  // a digit short
    ['3312 34567', 'QA'],  // a digit too many
    ['+971 50 123 4567', 'QA'],  // an Emirati mobile is not Qatari
    ['0532 123 45 67', 'TR'],  // Turkcell
    ['0542 123 45 67', 'TR'],  // Vodafone
    ['0505 123 45 67', 'TR'],  // Turk Telekom
    ['0555 123 45 67', 'TR'],  // Turk Telekom
    ['532 123 45 67', 'TR'],  // without the 0
    ['+90 532 123 45 67', 'TR'],
    ['905321234567', 'TR'],  // the calling code without +
    ['0561 123 45 67', 'TR'],  // not a mobile range
    ['0212 123 45 67', 'TR'],  // a landline
    ['0532 123 45 6', 'TR'],  // a digit short
    ['0532 123 45 678', 'TR'],  // a digit too many
    ['+30 691 234 5678', 'TR'],  // a Greek mobile is not Turkish
    ['050 123 4567', 'AE'],  // Etisalat
    ['052 123 4567', 'AE'],  // du
    ['053 123 4567', 'AE'],  // Virgin Mobile
    ['055 123 4567', 'AE'],  // du
    ['50 123 4567', 'AE'],  // without the 0
    ['+971 56 123 4567', 'AE'],
    ['971581234567', 'AE'],  // the calling code without +
    ['057 123 4567', 'AE'],  // not a mobile range
    ['04 234 5678', 'AE'],  // a landline
    ['050 123 456', 'AE'],  // a digit short
    ['050 123 45678', 'AE'],  // a digit too many
    ['+974 3312 3456', 'AE'],  // a Qatari mobile is not Emirati
    ['077 123 4567', 'YE'],  // Yemen Mobile
    ['073 312 3456', 'YE'],  // MTN
    ['071 123 4567', 'YE'],  // SabaFon
    ['070 123 4567', 'YE'],  // Y
    ['77 123 4567', 'YE'],  // without the 0
    ['+967 78 123 4567', 'YE'],
    ['967771234567', 'YE'],  // the calling code without +
    ['079 123 4567', 'YE'],  // not a mobile range
    ['01 234 567', 'YE'],  // a landline
    ['077 123 456', 'YE'],  // a digit short
    ['077 123 45678', 'YE'],  // a digit too many
    ['+966 50 123 4567', 'YE'],  // a Saudi mobile is not Yemeni
    ['8 701 123 4567', 'KZ'],  // Kcell/Activ
    ['8 777 123 4567', 'KZ'],  // Beeline
    ['8 707 123 4567', 'KZ'],  // T2
    ['8 747 123 4567', 'KZ'],  // T2
    ['701 123 4567', 'KZ'],  // without the 8
    ['+7 705 123 4567', 'KZ'],
    ['77751234567', 'KZ'],  // the calling code without +
    ['8 790 123 4567', 'KZ'],  // not a mobile range
    ['8 7172 12 34 56', 'KZ'],  // a landline in Astana
    ['8 701 123 456', 'KZ'],  // a digit short
    ['8 701 123 45678', 'KZ'],  // a digit too many
    ['+7 916 123 4567', 'KZ'],  // a Russian mobile shares +7 but is not Kazakh
    ['0700 123 456', 'KG'],  // Nur Telecom
    ['0555 123 456', 'KG'],  // ALFA Telecom
    ['0770 123 456', 'KG'],  // Sky mobile
    ['0220 123 456', 'KG'],  // Sky mobile
    ['+996 707 123 456', 'KG'],
    ['996555123456', 'KG'],  // the calling code without +
    ['700123456', 'KG'],  // without the 0
    ['0520 123 456', 'KG'],  // a mobile range with no carrier
    ['0830 123 456', 'KG'],  // not a mobile range
    ['0312 512 345', 'KG'],  // a landline in Bishkek
    ['0700 123 45', 'KG'],  // a digit short
    ['0700 123 4567', 'KG'],  // a digit too many
    ['90 012 3456', 'TJ'],  // Megafon
    ['93 512 3456', 'TJ'],  // Tcell
    ['91 812 3456', 'TJ'],  // ZET-MOBILE
    ['50 212 3456', 'TJ'],  // Tcell
    ['+992 92 712 3456', 'TJ'],
    ['992881234567', 'TJ'],  // the calling code without +
    ['0900 12 3456', 'TJ'],  // a leading 0: Tajik numbers have no trunk prefix
    ['95 123 4567', 'TJ'],  // a mobile range with no carrier
    ['60 123 4567', 'TJ'],  // not a mobile range
    ['372 21 2345', 'TJ'],  // a landline in Dushanbe
    ['90 012 345', 'TJ'],  // a digit short
    ['90 012 34567', 'TJ'],  // a digit too many
    ['077 123456', 'AM'],  // VivaCell-MTS
    ['091 234567', 'AM'],  // Team Telecom Armenia
    ['055 123456', 'AM'],  // Ucom
    ['+374 98 123456', 'AM'],
    ['37493123456', 'AM'],  // the calling code without +
    ['77123456', 'AM'],  // without the trunk 0
    ['092 123456', 'AM'],  // not a mobile range
    ['010 123456', 'AM'],  // a landline in Yerevan
    ['077 12345', 'AM'],  // a digit short
    ['077 1234567', 'AM'],  // a digit too many
    ['050 123 45 67', 'AZ'],  // Azercell
    ['055 123 45 67', 'AZ'],  // Bakcell
    ['070 123 45 67', 'AZ'],  // Nar Mobile
    ['040 123 45 67', 'AZ'],  // FONEX
    ['044 123 45 67', 'AZ'],  // Aztelekom
    ['036 554 12 34', 'AZ'],  // Naxtel
    ['+994 99 123 45 67', 'AZ'],
    ['994511234567', 'AZ'],  // the calling code without +
    ['501234567', 'AZ'],  // without the trunk 0
    ['052 123 45 67', 'AZ'],  // not a mobile range
    ['012 345 67 89', 'AZ'],  // a landline in Baku
    ['050 123 45 6', 'AZ'],  // a digit short
    ['050 123 45 678', 'AZ'],  // a digit too many
    ['03 123 456', 'LB'],  // Alfa
    ['71 123 456', 'LB'],  // Touch
    ['70 123 456', 'LB'],  // Alfa
    ['81 123 456', 'LB'],  // Alfa
    ['79 212 345', 'LB'],  // a mobile range with no carrier
    ['+961 3 123 456', 'LB'],
    ['96171123456', 'LB'],  // the calling code without +
    ['3 123 456', 'LB'],  // without the trunk 0
    ['78 123 456', 'LB'],  // not a mobile range
    ['01 123 456', 'LB'],  // a landline in Beirut
    ['03 123 45', 'LB'],  // a digit short
    ['71 123 4567', 'LB'],  // a digit too many
    ['050 123 4567', 'SA'],  // STC
    ['051 123 4567', 'SA'],  // Salam
    ['054 123 4567', 'SA'],  // Mobily
    ['057 123 4567', 'SA'],  // Virgin
    ['059 123 4567', 'SA'],  // Zain
    ['+966 55 123 4567', 'SA'],
    ['966531234567', 'SA'],  // the calling code without +
    ['501234567', 'SA'],  // without the trunk 0
    ['052 123 4567', 'SA'],  // not a mobile range
    ['0579 912345', 'SA'],  // 5799 isn't a mobile range, though 5790-5798 are
    ['011 234 5678', 'SA'],  // a landline in Riyadh
    ['050 123 456', 'SA'],  // a digit short
    ['050 123 45678', 'SA'],  // a digit too many
    ['0930 123 456', 'SY'],  // Syriatel
    ['0991 234 567', 'SY'],  // Syriatel
    ['0944 123 456', 'SY'],  // MTN
    ['0501 234 567', 'SY'],  // Rcell
    ['+963 98 123 4567', 'SY'],
    ['963901234567', 'SY'],  // the calling code without +
    ['930123456', 'SY'],  // without the trunk 0
    ['0921 234 567', 'SY'],  // not a mobile range
    ['011 234 5678', 'SY'],  // a landline in Damascus
    ['0930 123 45', 'SY'],  // a digit short
    ['0930 123 4567', 'SY'],  // a digit too many
    ['90 123 45 67', 'UZ'],  // Beeline
    ['33 123 45 67', 'UZ'],  // HUMANS
    ['93 123 45 67', 'UZ'],  // Ucell
    ['99 123 45 67', 'UZ'],  // Uzbektelecom
    ['98 123 45 67', 'UZ'],  // Perfectum
    ['97 123 45 67', 'UZ'],  // MobiUZ
    ['+998 91 234 56 78', 'UZ'],
    ['998501234567', 'UZ'],  // the calling code without +
    ['8 90 123 45 67', 'UZ'],  // the old 8 prefix, which Google's data doesn't take
    ['40 123 45 67', 'UZ'],  // not a mobile range
    ['71 123 45 67', 'UZ'],  // a landline in Tashkent
    ['90 123 45 6', 'UZ'],  // a digit short
    ['90 123 45 678', 'UZ'],  // a digit too many
    ['3212 3456', 'BH'],  // Batelco
    ['3312 3456', 'BH'],  // STC
    ['3612 3456', 'BH'],  // zain BH
    ['6630 1234', 'BH'],  // zain BH
    ['3012 3456', 'BH'],  // Telecommunications Regulatory Authority
    ['+973 3912 3456', 'BH'],
    ['97335123456', 'BH'],  // the calling code without +
    ['0 3212 3456', 'BH'],  // a 0 in front: Bahrain has no trunk prefix
    ['3861 2345', 'BH'],  // 386 isn't a mobile range, though 380-385 and 387-389 are
    ['1712 3456', 'BH'],  // a landline in Manama
    ['3212 345', 'BH'],  // a digit short
    ['3212 34567', 'BH'],  // a digit too many
    ['050 234 5678', 'IL'],  // Pelephone
    ['052 234 5678', 'IL'],  // Cellcom
    ['053 234 5678', 'IL'],  // Hot Mobile
    ['054 234 5678', 'IL'],  // Orange
    ['055 234 5678', 'IL'],  // Home Cellular
    ['056 234 5678', 'IL'],  // Ooredoo
    ['058 434 5678', 'IL'],  // Golan Telecom
    ['+972 50 234 5678', 'IL'],
    ['972522345678', 'IL'],  // the calling code without +
    ['502345678', 'IL'],  // without the trunk 0
    ['058 234 5678', 'IL'],  // 0582 isn't a mobile range, though 0583-0587 are
    ['02 123 4567', 'IL'],  // a landline in Jerusalem
    ['050 234 567', 'IL'],  // a digit short
    ['050 234 56789', 'IL'],  // a digit too many
    ['4123 4567', 'KW'],  // Virgin mobile
    ['5012 3456', 'KW'],  // VIVA
    ['6612 3456', 'KW'],  // Ooredoo
    ['9012 3456', 'KW'],  // Zain
    ['+965 9912 3456', 'KW'],
    ['96555123456', 'KW'],  // the calling code without +
    ['0 9012 3456', 'KW'],  // a 0 in front: Kuwait has no trunk prefix
    ['9150 1234', 'KW'],  // 915 isn't a mobile range, though 9100, 9110, 9111 and 9199 are
    ['2212 3456', 'KW'],  // a landline
    ['9012 345', 'KW'],  // a digit short
    ['9012 34567', 'KW'],  // a digit too many
    ['7123 4567', 'OM'],  // Omantel
    ['7412 3456', 'OM'],  // Ooredoo
    ['7512 3456', 'OM'],  // Vodafone Oman
    ['+968 9912 3456', 'OM'],
    ['96877123456', 'OM'],  // the calling code without +
    ['0 9212 3456', 'OM'],  // a 0 in front: Oman has no trunk prefix
    ['7312 3456', 'OM'],  // 73 isn't a mobile range
    ['9001 2345', 'OM'],  // premium rate: 900 isn't mobile, though 901-909 are
    ['2412 3456', 'OM'],  // a landline
    ['9212 345', 'OM'],  // a digit short
    ['9212 34567', 'OM'],  // a digit too many
    ['9412 3456', 'CY'],  // Cablenet
    ['9423 4567', 'CY'],  // Epic
    ['9512 3456', 'CY'],  // PrimeTel
    ['9612 3456', 'CY'],  // MTN
    ['9712 3456', 'CY'],  // Cytamobile-Vodafone
    ['+357 9912 3456', 'CY'],
    ['35796123456', 'CY'],  // the calling code without +
    ['9101 2345', 'CY'],  // 910 is mobile, though the rest of 91 isn't
    ['0 9912 3456', 'CY'],  // a 0 in front: Cyprus has no trunk prefix
    ['9812 3456', 'CY'],  // 98 isn't a mobile range
    ['2212 3456', 'CY'],  // a landline
    ['9912 345', 'CY'],  // a digit short
    ['9912 34567', 'CY'],  // a digit too many
    ['555 12 34 56', 'GE'],  // Silknet
    ['568 12 34 56', 'GE'],  // Cellfie
    ['599 12 34 56', 'GE'],  // MagtiCom
    ['559 12 34 56', 'GE'],  // Globalcell
    ['578 12 34 56', 'GE'],  // a mobile range Google names no carrier for
    ['+995 599 12 34 56', 'GE'],
    ['995591123456', 'GE'],  // the calling code without +
    ['0 599 12 34 56', 'GE'],  // with the trunk 0
    ['560 12 34 56', 'GE'],  // 560 isn't a mobile range
    ['32 212 34 56', 'GE'],  // a landline in Tbilisi
    ['599 12 34 5', 'GE'],  // a digit short
    ['599 12 34 567', 'GE'],  // a digit too many
    ['8 65 12 34 56', 'TM'],  // TM-Cell
    ['8 71 12 34 56', 'TM'],  // TM-Cell
    ['8 66 12 34 56', 'TM'],  // MTS (BARASH Communication)
    ['8 60 12 34 56', 'TM'],  // a mobile range Google names no carrier for
    ['+993 65 12 34 56', 'TM'],
    ['99363123456', 'TM'],  // the calling code without +
    ['65 12 34 56', 'TM'],  // without the trunk 8
    ['8 73 12 34 56', 'TM'],  // 73 isn't a mobile range
    ['8 12 34 56 78', 'TM'],  // a landline in Ashgabat
    ['8 65 12 34 5', 'TM'],  // a digit short
    ['8 65 12 34 567', 'TM'],  // a digit too many
    ['(246) 230-1234', 'BB'],  // Cable & Wireless
    ['246 256 1234', 'BB'],  // Digicel
    ['246 450 1234', 'BB'],  // Sunbeach Communications
    ['246 446 1234', 'BB'],  // Neptune Communications
    ['246 695 1234', 'BB'],  // Ozone
    ['+1 246 821 1234', 'BB'],
    ['12462301234', 'BB'],  // the calling code without +
    ['1 246 230 1234', 'BB'],  // with the trunk 1
    ['246 420 1234', 'BB'],  // a landline
    ['246 230 123', 'BB'],  // a digit short
    ['246 230 12345', 'BB'],  // a digit too many
    ['(767) 225-1234', 'DM'],  // Cable & Wireless
    ['767 615 1234', 'DM'],  // Digicel
    ['767 701 1234', 'DM'],  // a mobile range Google names no carrier for
    ['+1 767 275 1234', 'DM'],
    ['17673151234', 'DM'],  // the calling code without +
    ['1 767 225 1234', 'DM'],  // with the trunk 1
    ['767 448 1234', 'DM'],  // a landline
    ['767 225 123', 'DM'],  // a digit short
    ['767 225 12345', 'DM'],  // a digit too many
    ['809 220 1234', 'DO'],  // Claro
    ['809 204 1234', 'DO'],  // Altice
    ['809 290 1234', 'DO'],  // Tricom
    ['809 300 1234', 'DO'],  // Viva
    ['809 800 1234', 'DO'],  // Orange
    ['809 210 1234', 'DO'],  // fixed line or mobile, no carrier named
    ['829 261 1234', 'DO'],  // a mobile range Google names no carrier for
    ['+1 849 301 1234', 'DO'],
    ['18092201234', 'DO'],  // the calling code without +
    ['1 809 220 1234', 'DO'],  // with the trunk 1
    ['809 200 1234', 'DO'],  // toll-free
    ['809 220 123', 'DO'],  // a digit short
    ['809 220 12345', 'DO'],  // a digit too many
    ['3412 3456', 'HT'],  // Digicel
    ['3212 3456', 'HT'],  // Natcom
    ['4512 3456', 'HT'],  // a mobile range Google names no carrier for
    ['+509 3712 3456', 'HT'],
    ['50955123456', 'HT'],  // the calling code without +
    ['2212 3456', 'HT'],  // a landline
    ['8012 3456', 'HT'],  // toll-free
    ['9612 3456', 'HT'],  // VoIP
    ['3412 345', 'HT'],  // a digit short
    ['3412 34567', 'HT'],  // a digit too many
    ['876 240 1234', 'JM'],  // Digicel
    ['876 201 1234', 'JM'],  // Cable & Wireless
    ['876 502 1234', 'JM'],  // C&W, as Google names some ranges
    ['658 200 1234', 'JM'],  // Flow, area code 658
    ['876 211 1234', 'JM'],  // a mobile range Google names no carrier for
    ['876 523 1234', 'JM'],  // Digicel, fixed line or mobile
    ['+1 876 350 1234', 'JM'],
    ['18764401234', 'JM'],  // the calling code without +
    ['1 658 210 1234', 'JM'],  // with the trunk 1
    ['876 601 1234', 'JM'],  // a landline
    ['876 240 123', 'JM'],  // a digit short
    ['876 240 12345', 'JM'],  // a digit too many
    ['600 1234', 'BZ'],  // Belize Telemedia Ltd (Digi)
    ['650 1234', 'BZ'],  // Speednet (Smart)
    ['657 1234', 'BZ'],  // a mobile range Google names no carrier for
    ['+501 610 1234', 'BZ'],
    ['5016601234', 'BZ'],  // the calling code without +
    ['222 1234', 'BZ'],  // a landline
    ['822 1234', 'BZ'],  // a landline
    ['600 123', 'BZ'],  // a digit short
    ['600 12345', 'BZ'],  // a digit too many
    ['7012 3456', 'SV'],  // Claro
    ['6012 3456', 'SV'],  // Tigo
    ['5005 1234', 'SV'],  // Digicel
    ['6080 1234', 'SV'],  // Movistar
    ['6320 1234', 'SV'],  // SIGET
    ['7980 1234', 'SV'],  // Intelfon
    ['6060 1234', 'SV'],  // a mobile range Google names no carrier for
    ['+503 7123 4567', 'SV'],
    ['50370123456', 'SV'],  // the calling code without +
    ['2212 3456', 'SV'],  // a landline
    ['7012 345', 'SV'],  // a digit short
    ['7012 34567', 'SV'],  // a digit too many
    ['3012 3456', 'GT'],  // Tigo
    ['4012 3456', 'GT'],  // Tigo
    ['3940 1234', 'GT'],  // Telgua
    ['5012 3456', 'GT'],  // Telgua
    ['3400 1234', 'GT'],  // Movistar
    ['8001 2345', 'GT'],  // Tigo, in the 800-804 mobile range
    ['3570 1234', 'GT'],  // a mobile range Google names no carrier for
    ['+502 3012 3456', 'GT'],
    ['50230123456', 'GT'],  // the calling code without +
    ['2212 3456', 'GT'],  // a landline
    ['3012 345', 'GT'],  // a digit short
    ['3012 34567', 'GT'],  // a digit too many
    ['3012 3456', 'HN'],  // Sercom (Claro)
    ['7012 3456', 'HN'],  // HONDUTEL
    ['8012 3456', 'HN'],  // Digicel Honduras
    ['9012 3456', 'HN'],  // Celtel (Tigo)
    ['+504 9123 4567', 'HN'],
    ['50490123456', 'HN'],  // the calling code without +
    ['2232 1234', 'HN'],  // a landline
    ['6012 3456', 'HN'],  // no range in Google's data
    ['9012 345', 'HN'],  // a digit short
    ['9012 34567', 'HN'],  // a digit too many
    ['+1 201 555 0123', 'US'], // fixed line or mobile: the US doesn't tell them apart
    ['220 023 4567', 'MX'],  // Google names no carrier; a mobile or landline range
    ['+52 220 023 4567', 'MX'],
    ['522200234567', 'MX'],  // the calling code without +
    ['200 123 4567', 'MX'],  // a landline
    ['220023456', 'MX'],  // a digit short
    ['22002345675', 'MX'],  // a digit too many
    ['5500 4567', 'NI'],  // Claro
    ['6200 4567', 'NI'],  // CooTel
    ['7500 4567', 'NI'],  // Movistar
    ['8000 4567', 'NI'],  // a mobile range Google names no carrier for
    ['+505 5500 4567', 'NI'],
    ['50555004567', 'NI'],  // the calling code without +
    ['2123 4567', 'NI'],  // a landline
    ['5500456', 'NI'],  // a digit short
    ['550045675', 'NI'],  // a digit too many
    ['0675-345-6789', 'AR'],  // Google names no carrier
    ['+54 675-345-6789', 'AR'],
    ['546753456789', 'AR'],  // the calling code without +
    ['011 2345-6789', 'AR'],  // a landline
    ['0675345678', 'AR'],  // a digit short
    ['067534567895', 'AR'],  // a digit too many
    ['57004567', 'BO'],  // Entel
    ['60004567', 'BO'],  // Nuevatel
    ['62004567', 'BO'],  // Tigo
    ['66004567', 'BO'],  // a mobile range Google names no carrier for
    ['+591 57004567', 'BO'],
    ['59157004567', 'BO'],  // the calling code without +
    ['2 2123456', 'BO'],  // a landline
    ['5700456', 'BO'],  // a digit short
    ['570045675', 'BO'],  // a digit too many
    ['(11) 97123-4567', 'BR'],  // Vivo
    ['(11) 98123-4567', 'BR'],  // TIM
    ['(11) 99123-4567', 'BR'],  // Claro
    ['(11) 7123-4567', 'BR'],  // a mobile range Google names no carrier for
    ['+55 11 97123-4567', 'BR'],
    ['5511971234567', 'BR'],  // the calling code without +
    ['(11) 2345-6789', 'BR'],  // a landline
    ['1197123456', 'BR'],  // a digit short
    ['119712345675', 'BR'],  // a digit too many
    ['300 0234567', 'CO'],  // Tigo
    ['302 5234567', 'CO'],  // Partners Telecom Colombia
    ['303 0234567', 'CO'],  // Uff!
    ['305 4234567', 'CO'],  // Movil Exito
    ['310 2234567', 'CO'],  // Claro
    ['315 0234567', 'CO'],  // Movistar
    ['300 1234567', 'CO'],  // a mobile range Google names no carrier for
    ['+57 300 0234567', 'CO'],
    ['573000234567', 'CO'],  // the calling code without +
    ['(601) 2345678', 'CO'],  // a landline
    ['300023456', 'CO'],  // a digit short
    ['30002345675', 'CO'],  // a digit too many
    ['600 0234', 'GY'],  // Digicel Guyana
    ['609 0234', 'GY'],  // GTT
    ['631 0234', 'GY'],  // Green Gibraltar
    ['635 0234', 'GY'],  // E-Networks
    ['605 0234', 'GY'],  // a mobile range Google names no carrier for
    ['+592 600 0234', 'GY'],
    ['5926000234', 'GY'],  // the calling code without +
    ['220 1234', 'GY'],  // a landline
    ['600023', 'GY'],  // a digit short
    ['60002345', 'GY'],  // a digit too many
    ['0951 056789', 'PY'],  // VOX
    ['0971 056789', 'PY'],  // Personal
    ['0981 056789', 'PY'],  // Tigo
    ['0991 056789', 'PY'],  // Claro
    ['+595 951 056789', 'PY'],
    ['595951056789', 'PY'],  // the calling code without +
    ['(021) 234 5678', 'PY'],  // a landline
    ['095105678', 'PY'],  // a digit short
    ['09510567895', 'PY'],  // a digit too many
    ['200 0345', 'FJ'],  // Vodafone
    ['500 0345', 'FJ'],  // Digicel
    ['+679 200 0345', 'FJ'],
    ['6792000345', 'FJ'],  // the calling code without +
    ['321 2345', 'FJ'],  // a landline
    ['200034', 'FJ'],  // a digit short
    ['20003455', 'FJ'],  // a digit too many
    ['7000 3456', 'PG'],  // Digicel
    ['7500 3456', 'PG'],  // bmobile
    ['8100 3456', 'PG'],  // Vodafone
    ['+675 7000 3456', 'PG'],
    ['67570003456', 'PG'],  // the calling code without +
    ['312 3456', 'PG'],  // a landline
    ['7000345', 'PG'],  // a digit short
    ['700034565', 'PG'],  // a digit too many
    ['68 00234', 'SB'],  // Satsol
    ['71 00234', 'SB'],  // Solomon Telekom
    ['84 00234', 'SB'],  // BMobile
    ['99 00234', 'SB'],  // Smile
    ['+677 68 00234', 'SB'],
    ['6776800234', 'SB'],  // the calling code without +
    ['40123', 'SB'],  // a landline
    ['680023', 'SB'],  // a digit short
    ['68002345', 'SB'],  // a digit too many
    ['500 0345', 'VU'],  // Digicel
    ['700 0345', 'VU'],  // Telecom Vanuatu Ltd
    ['800 0345', 'VU'],  // Wan Tok
    ['+678 500 0345', 'VU'],
    ['6785000345', 'VU'],  // the calling code without +
    ['22123', 'VU'],  // a landline
    ['500034', 'VU'],  // a digit short
    ['50003455', 'VU'],  // a digit too many
    ['50 234', 'CK'],  // Bluesky
    ['+682 50 234', 'CK'],
    ['68250234', 'CK'],  // the calling code without +
    ['21 234', 'CK'],  // a landline
    ['5023', 'CK'],  // a digit short
    ['502345', 'CK'],  // a digit too many
    ['71 00345', 'WS'],  // Vodafone
    ['72 00345', 'WS'],  // Digicel
    ['+685 71 00345', 'WS'],
    ['6857100345', 'WS'],  // the calling code without +
    ['22123', 'WS'],  // a landline
    ['710034', 'WS'],  // a digit short
    ['71003455', 'WS'],  // a digit too many
    ['540 0123', 'TO'],  // Toko Wireless
    ['681 0123', 'TO'],  // Digicel
    ['720 0123', 'TO'],  // U-Call Tonga
    ['600 0123', 'TO'],  // a mobile range Google names no carrier for
    ['+676 540 0123', 'TO'],
    ['6765400123', 'TO'],  // the calling code without +
    ['20-123', 'TO'],  // a landline
    ['540012', 'TO'],  // a digit short
    ['54001235', 'TO'],  // a digit too many
    ['0562 02 345', 'MD'],  // IDC
    ['0600 02 345', 'MD'],  // Orange
    ['0670 02 345', 'MD'],  // Moldtelecom
    ['0760 02 345', 'MD'],  // Moldcell
    ['0613 02 345', 'MD'],  // a mobile range Google names no carrier for
    ['+373 562 02 345', 'MD'],
    ['37356202345', 'MD'],  // the calling code without +
    ['022 212 345', 'MD'],  // a landline
    ['05620234', 'MD'],  // a digit short
    ['0562023455', 'MD'],  // a digit too many
    ['8 (900) 045-67-89', 'RU'],  // Motiv
    ['8 (900) 145-67-89', 'RU'],  // T2
    ['8 (900) 745-67-89', 'RU'],  // Antares
    ['8 (902) 345-67-89', 'RU'],  // MTS
    ['8 (903) 045-67-89', 'RU'],  // Beeline
    ['8 (904) 745-67-89', 'RU'],  // MegaFon
    ['8 (900) 845-67-89', 'RU'],  // a mobile range Google names no carrier for
    ['+7 900 045-67-89', 'RU'],
    ['79000456789', 'RU'],  // the calling code without +
    ['8 (301) 123-45-67', 'RU'],  // a landline
    ['900045678', 'RU'],  // a digit short
    ['90004567895', 'RU'],  // a digit too many
    ['067 202 3456', 'AL'],  // One
    ['069 002 3456', 'AL'],  // Vodafone
    ['+355 67 202 3456', 'AL'],
    ['355672023456', 'AL'],  // the calling code without +
    ['022 345 678', 'AL'],  // a landline
    ['067202345', 'AL'],  // a digit short
    ['06720234565', 'AL'],  // a digit too many
    ['70 00 23 45', 'TG'],  // Togo Telecom
    ['78 00 23 45', 'TG'],  // Moov
    ['+228 70 00 23 45', 'TG'],
    ['22870002345', 'TG'],  // the calling code without +
    ['22 21 23 45', 'TG'],  // a landline
    ['7000234', 'TG'],  // a digit short
    ['700023455', 'TG'],  // a digit too many
    ['0111 03 45 67', 'MW'],  // Malawi Telecom-munications Ltd (MTL)
    ['0210 03 45 67', 'MW'],  // Zero2
    ['0310 03 45 67', 'MW'],  // TNM
    ['0770 03 45 67', 'MW'],  // Globally Advanced Integrated Networks Ltd
    ['0980 03 45 67', 'MW'],  // Airtel
    ['+265 111 03 45 67', 'MW'],
    ['265111034567', 'MW'],  // the calling code without +
    ['01 234 567', 'MW'],  // a landline
    ['011103456', 'MW'],  // a digit short
    ['01110345675', 'MW'],  // a digit too many
    ['130 0345 6789', 'CN'],  // China Unicom
    ['133 0345 6789', 'CN'],  // China Telecom
    ['134 0345 6789', 'CN'],  // China Mobile
    ['161 0345 6789', 'CN'],  // China Broadnet
    ['134 9345 6789', 'CN'],  // a mobile range Google names no carrier for
    ['+86 130 0345 6789', 'CN'],
    ['8613003456789', 'CN'],  // the calling code without +
    ['010 1234 5678', 'CN'],  // a landline
    ['1300345678', 'CN'],  // a digit short
    ['130034567895', 'CN'],  // a digit too many
    ['070-1034-5678', 'JP'],  // NTT Docomo
    ['070-1134-5678', 'JP'],  // Softbank
    ['070-2034-5678', 'JP'],  // KDDI
    ['070-3834-5678', 'JP'],  // Okinawa Cellular
    ['070-8334-5678', 'JP'],  // Rakuten Communications
    ['060-1034-5678', 'JP'],  // a mobile range Google names no carrier for
    ['+81 70-1034-5678', 'JP'],
    ['817010345678', 'JP'],  // the calling code without +
    ['03-1234-5678', 'JP'],  // a landline
    ['0701034567', 'JP'],  // a digit short
    ['070103456785', 'JP'],  // a digit too many
    ['6200 3456', 'MO'],  // CTM
    ['6210 3456', 'MO'],  // China Telecom
    ['6220 3456', 'MO'],  // 3
    ['6690 3456', 'MO'],  // Guangxing Communication Co
    ['6510 3456', 'MO'],  // a mobile range Google names no carrier for
    ['+853 6200 3456', 'MO'],
    ['85362003456', 'MO'],  // the calling code without +
    ['2821 2345', 'MO'],  // a landline
    ['6200345', 'MO'],  // a digit short
    ['620034565', 'MO'],  // a digit too many
    ['5000 3456', 'MN'],  // Unitel
    ['5050 3456', 'MN'],  // Mobicom
    ['6000 3456', 'MN'],  // ONDO
    ['6900 3456', 'MN'],  // Skytel
    ['7200 3456', 'MN'],  // Lime
    ['7800 3456', 'MN'],  // G-Mobile
    ['+976 5000 3456', 'MN'],
    ['97650003456', 'MN'],  // the calling code without +
    ['5312 3456', 'MN'],  // a landline
    ['5000345', 'MN'],  // a digit short
    ['500034565', 'MN'],  // a digit too many
    ['010-000-0000', 'KR'],  // LG U+
    ['010-200-0000', 'KR'],  // SKTellink
    ['010-300-0000', 'KR'],  // KT
    ['010-100-0000', 'KR'],  // a mobile range Google names no carrier for
    ['+82 10-000-0000', 'KR'],
    ['82100000000', 'KR'],  // the calling code without +
    ['02-212-3456', 'KR'],  // a landline
    ['010000000', 'KR'],  // a digit short
    ['0900 045 678', 'TW'],  // FarEasTone
    ['0900 645 678', 'TW'],  // Chunghwa Telecom
    ['0901 045 678', 'TW'],  // Taiwan Mobile
    ['0902 045 678', 'TW'],  // T Star
    ['0901 545 678', 'TW'],  // a mobile range Google names no carrier for
    ['+886 900 045 678', 'TW'],
    ['886900045678', 'TW'],  // the calling code without +
    ['02 2123 4567', 'TW'],  // a landline
    ['090004567', 'TW'],  // a digit short
    ['09000456785', 'TW'],  // a digit too many
    ['(242) 359-1234', 'BS'],  // BaTelCo
    ['+1 242-359-1234', 'BS'],
    ['12423591234', 'BS'],  // the calling code without +
    ['(242) 345-6789', 'BS'],  // a landline
    ['242359123', 'BS'],  // a digit short
    ['24235912345', 'BS'],  // a digit too many
    ['05 0004567', 'CU'],  // etecsa
    ['+53 5 0004567', 'CU'],
    ['5350004567', 'CU'],  // the calling code without +
    ['(07) 1234567', 'CU'],  // a landline
    ['05000456', 'CU'],  // a digit short
    ['0500045675', 'CU'],  // a digit too many
    ['(868) 291-1234', 'TT'],  // Digicel
    ['(868) 491-1234', 'TT'],  // bmobile
    ['+1 868-291-1234', 'TT'],
    ['18682911234', 'TT'],  // the calling code without +
    ['(868) 221-1234', 'TT'],  // a landline
    ['868291123', 'TT'],  // a digit short
    ['86829112345', 'TT'],  // a digit too many
    ['6000-4567', 'PA'],  // Digicel
    ['6160-4567', 'PA'],  // Telefónica Móviles
    ['6170-4567', 'PA'],  // Claro
    ['6330-4567', 'PA'],  // Cable & Wireless
    ['+507 6000-4567', 'PA'],
    ['50760004567', 'PA'],  // the calling code without +
    ['200-1234', 'PA'],  // a landline
    ['6000456', 'PA'],  // a digit short
    ['600045675', 'PA'],  // a digit too many
    ['(2) 2203 4567', 'CL'],  // Compania De Telecomunicaciones De Chile S.A.
    ['(2) 2243 4567', 'CL'],  // Gtd Manquehue S.A.
    ['(2) 2253 4567', 'CL'],  // Complejo Manufacturero De Equipos Telefonicos S.A.C.I.
    ['(2) 2303 4567', 'CL'],  // Entel
    ['(2) 2313 4567', 'CL'],  // Vtr Banda Ancha (Chile) S.A.
    ['(2) 2383 4567', 'CL'],  // Gtd Telesat S.A.
    ['(2) 2003 4567', 'CL'],  // a mobile range Google names no carrier for
    ['+56 2 2203 4567', 'CL'],
    ['56222034567', 'CL'],  // the calling code without +
    ['600 123 456', 'CL'],  // a landline
    ['22203456', 'CL'],  // a digit short
    ['2220345675', 'CL'],  // a digit too many
    ['093 003 4567', 'EC'],  // Tigo
    ['093 903 4567', 'EC'],  // Claro
    ['096 003 4567', 'EC'],  // CNT
    ['095 803 4567', 'EC'],  // a mobile range Google names no carrier for
    ['+593 93 003 4567', 'EC'],
    ['593930034567', 'EC'],  // the calling code without +
    ['(02) 212-3456', 'EC'],  // a landline
    ['093003456', 'EC'],  // a digit short
    ['09300345675', 'EC'],  // a digit too many
    ['900 045 678', 'PE'],  // Claro
    ['902 045 678', 'PE'],  // Entel
    ['909 045 678', 'PE'],  // Americatel
    ['919 945 678', 'PE'],  // Intermax
    ['920 045 678', 'PE'],  // Movistar
    ['911 045 678', 'PE'],  // a mobile range Google names no carrier for
    ['+51 900 045 678', 'PE'],
    ['51900045678', 'PE'],  // the calling code without +
    ['(01) 1234567', 'PE'],  // a landline
    ['90004567', 'PE'],  // a digit short
    ['9000456785', 'PE'],  // a digit too many
    ['600-0345', 'SR'],  // Telesur
    ['710-0345', 'SR'],  // Digicel
    ['+597 600-0345', 'SR'],
    ['5976000345', 'SR'],  // the calling code without +
    ['211-234', 'SR'],  // a landline
    ['600034', 'SR'],  // a digit short
    ['60003455', 'SR'],  // a digit too many
    ['091 001 234', 'UY'],  // Antel
    ['093 001 234', 'UY'],  // Movistar
    ['096 001 234', 'UY'],  // Claro
    ['+598 91 001 234', 'UY'],
    ['59891001234', 'UY'],  // the calling code without +
    ['2123 1234', 'UY'],  // a landline
    ['09100123', 'UY'],  // a digit short
    ['0910012345', 'UY'],  // a digit too many
    ['62001234', 'KI'],  // Ocean Link
    ['70001234', 'KI'],  // ATHKL
    ['+686 62001234', 'KI'],
    ['68662001234', 'KI'],  // the calling code without +
    ['31234', 'KI'],  // a landline
    ['6200123', 'KI'],  // a digit short
    ['620012345', 'KI'],  // a digit too many
    ['360 02 34', 'CV'],  // CVMOVEL
    ['510 02 34', 'CV'],  // T+
    ['900 02 34', 'CV'],  // a mobile range Google names no carrier for
    ['+238 360 02 34', 'CV'],
    ['2383600234', 'CV'],  // the calling code without +
    ['221 12 34', 'CV'],  // a landline
    ['360023', 'CV'],  // a digit short
    ['36002345', 'CV'],  // a digit too many
    ['4060 4567', 'HK'],  // China Unicom
    ['4093 4567', 'HK'],  // China Mobile
    ['4243 4567', 'HK'],  // China Telecom Global Limited
    ['4410 4567', 'HK'],  // HKT
    ['4420 4567', 'HK'],  // Hutchison Telecom
    ['4607 4567', 'HK'],  // Multibyte
    ['5549 4567', 'HK'],  // a mobile range Google names no carrier for
    ['+852 4060 4567', 'HK'],
    ['85240604567', 'HK'],  // the calling code without +
    ['2123 4567', 'HK'],  // a landline
    ['4060456', 'HK'],  // a digit short
    ['406045675', 'HK'],  // a digit too many
    ['3005 3456', 'CR'],  // Kolbi ICE
    ['6000 3456', 'CR'],  // Movistar
    ['7000 3456', 'CR'],  // Claro
    ['7302 3456', 'CR'],  // a mobile range Google names no carrier for
    ['+506 3005 3456', 'CR'],
    ['50630053456', 'CR'],  // the calling code without +
    ['2212 3456', 'CR'],  // a landline
    ['3005345', 'CR'],  // a digit short
    ['300534565', 'CR'],  // a digit too many
    ['0412-0234567', 'VE'],  // Digitel GSM
    ['0414-0234567', 'VE'],  // movistar
    ['0416-0234567', 'VE'],  // Movilnet
    ['0415-0234567', 'VE'],  // a mobile range Google names no carrier for
    ['+58 412-0234567', 'VE'],
    ['584120234567', 'VE'],  // the calling code without +
    ['0212-1234567', 'VE'],  // a landline
    ['0412023456', 'VE'],  // a digit short
    ['041202345675', 'VE'],  // a digit too many
    ['(204) 234-5678', 'CA'],  // Google names no carrier; a mobile or landline range
    ['+1 204-234-5678', 'CA'],
    ['12042345678', 'CA'],  // the calling code without +
    ['204234567', 'CA'],  // a digit short
    ['20423456785', 'CA'],  // a digit too many
    ['(201) 255-0123', 'US'],  // Google names no carrier; a mobile or landline range
    ['+1 201-255-0123', 'US'],
    ['12012550123', 'US'],  // the calling code without +
    ['201255012', 'US'],  // a digit short
    ['20125501235', 'US'],  // a digit too many
    ['0400 045 678', 'AU'],  // Telstra
    ['0401 045 678', 'AU'],  // Optus
    ['0404 045 678', 'AU'],  // Vodafone
    ['0420 045 678', 'AU'],  // Symbio Networks
    ['0420 145 678', 'AU'],  // Pivotel Satellite
    ['0440 045 678', 'AU'],  // Aazad distribution discretionary trust
    ['0444 045 678', 'AU'],  // a mobile range Google names no carrier for
    ['+61 400 045 678', 'AU'],
    ['61400045678', 'AU'],  // the calling code without +
    ['(02) 1234 5678', 'AU'],  // a landline
    ['040004567', 'AU'],  // a digit short
    ['04000456785', 'AU'],  // a digit too many
    ['601 023 456', 'CZ'],  // O2
    ['603 023 456', 'CZ'],  // T-Mobile
    ['608 023 456', 'CZ'],  // Vodafone
    ['704 023 456', 'CZ'],  // SAZKA sazkova kancelar, a.s
    ['705 023 456', 'CZ'],  // CEZ Group
    ['706 023 456', 'CZ'],  // DataCell
    ['703 723 456', 'CZ'],  // a mobile range Google names no carrier for
    ['+420 601 023 456', 'CZ'],
    ['420601023456', 'CZ'],  // the calling code without +
    ['212 345 678', 'CZ'],  // a landline
    ['60102345', 'CZ'],  // a digit short
    ['6010234565', 'CZ'],  // a digit too many
    ['06 20 003 4567', 'HU'],  // Yettel Hungary
    ['06 30 003 4567', 'HU'],  // Magyar Telekom
    ['06 31 213 4567', 'HU'],  // One
    ['06 50 803 4567', 'HU'],  // MVM Net
    ['06 31 003 4567', 'HU'],  // a mobile range Google names no carrier for
    ['+36 20 003 4567', 'HU'],
    ['36200034567', 'HU'],  // the calling code without +
    ['(06 1) 234 5678', 'HU'],  // a landline
    ['20003456', 'HU'],  // a digit short
    ['2000345675', 'HU'],  // a digit too many
    ['211 045 678', 'PL'],  // Plus
    ['211 145 678', 'PL'],  // Polska Spoka Gazownictwa Sp
    ['212 045 678', 'PL'],  // Orange
    ['450 045 678', 'PL'],  // Play
    ['532 045 678', 'PL'],  // T-Mobile
    ['573 545 678', 'PL'],  // UPC Polska
    ['451 045 678', 'PL'],  // a mobile range Google names no carrier for
    ['+48 211 045 678', 'PL'],
    ['48211045678', 'PL'],  // the calling code without +
    ['12 345 67 89', 'PL'],  // a landline
    ['21104567', 'PL'],  // a digit short
    ['2110456785', 'PL'],  // a digit too many
    ['0700 034 567', 'RO'],  // Enigma-System
    ['0701 334 567', 'RO'],  // Lycamobile
    ['0705 034 567', 'RO'],  // Iristel
    ['0711 034 567', 'RO'],  // Orange
    ['0720 034 567', 'RO'],  // Vodafone
    ['0770 034 567', 'RO'],  // Digi Mobil
    ['0700 134 567', 'RO'],  // a mobile range Google names no carrier for
    ['+40 700 034 567', 'RO'],
    ['40700034567', 'RO'],  // the calling code without +
    ['021 123 4567', 'RO'],  // a landline
    ['070003456', 'RO'],  // a digit short
    ['07000345675', 'RO'],  // a digit too many
    ['0901 023 456', 'SK'],  // T-Mobile (Slovak Telekom)
    ['0905 023 456', 'SK'],  // Orange
    ['0940 023 456', 'SK'],  // Telefonica O2
    ['0943 023 456', 'SK'],  // BSG Estonia
    ['0943 123 456', 'SK'],  // Alternet, s.r.o.
    ['0950 023 456', 'SK'],  // 4ka of SWAN
    ['0943 223 456', 'SK'],  // a mobile range Google names no carrier for
    ['+421 901 023 456', 'SK'],
    ['421901023456', 'SK'],  // the calling code without +
    ['02 212 345 67', 'SK'],  // a landline
    ['090102345', 'SK'],  // a digit short
    ['09010234565', 'SK'],  // a digit too many
    ['20 10 23 45', 'DK'],  // tdc
    ['20 60 23 45', 'DK'],  // telenor
    ['23 10 23 45', 'DK'],  // Nuuday
    ['23 95 23 45', 'DK'],  // telia
    ['25 90 23 45', 'DK'],  // mi carrier services
    ['25 91 23 45', 'DK'],  // link mobile
    ['34 30 23 45', 'DK'],  // a mobile range Google names no carrier for
    ['+45 20 10 23 45', 'DK'],
    ['4520102345', 'DK'],  // the calling code without +
    ['2010234', 'DK'],  // a digit short
    ['201023455', 'DK'],  // a digit too many
    ['040 045678', 'FI'],  // Telia
    ['041 045678', 'FI'],  // DNA
    ['043 245678', 'FI'],  // Nord Connect SIA
    ['045 145678', 'FI'],  // Elisa
    ['045 445678', 'FI'],  // Nokia
    ['045 545678', 'FI'],  // Suomen Virveverkko
    ['043 045678', 'FI'],  // a mobile range Google names no carrier for
    ['+358 40 045678', 'FI'],
    ['35840045678', 'FI'],  // the calling code without +
    ['013 1234567', 'FI'],  // a landline
    ['40 00 23 45', 'NO'],  // telia
    ['40 04 23 45', 'NO'],  // telenor norge
    ['40 25 23 45', 'NO'],  // sierra wireless
    ['40 65 23 45', 'NO'],  // telia telecom solution
    ['40 66 23 45', 'NO'],  // Billity
    ['40 67 23 45', 'NO'],  // nextgentel
    ['46 99 23 45', 'NO'],  // a mobile range Google names no carrier for
    ['+47 40 00 23 45', 'NO'],
    ['4740002345', 'NO'],  // the calling code without +
    ['21 23 45 67', 'NO'],  // a landline
    ['4000234', 'NO'],  // a digit short
    ['400023455', 'NO'],  // a digit too many
    ['070-003 45 67', 'SE'],  // Tele2 Sverige
    ['070-103 45 67', 'SE'],  // SPINBOX AB
    ['070-113 45 67', 'SE'],  // Telenor Sverige
    ['070-133 45 67', 'SE'],  // EU Tel AB
    ['070-193 45 67', 'SE'],  // Com Hem
    ['070-203 45 67', 'SE'],  // TeliaSonera
    ['070-173 45 67', 'SE'],  // a mobile range Google names no carrier for
    ['+46 70 003 45 67', 'SE'],
    ['46700034567', 'SE'],  // the calling code without +
    ['08-12 34 56', 'SE'],  // a landline
    ['070003456', 'SE'],  // a digit short
    ['07000345675', 'SE'],  // a digit too many
    ['300 345', 'AD'],  // Andorra Telecom
    ['+376 300 345', 'AD'],
    ['376300345', 'AD'],  // the calling code without +
    ['712 345', 'AD'],  // a landline
    ['30034', 'AD'],  // a digit short
    ['3003455', 'AD'],  // a digit too many
    ['098 034 567', 'HR'],  // Hrvatski Telekom
    ['090 103 4567', 'HR'],  // Tele2
    ['091 003 4567', 'HR'],  // A1 Telekom
    ['097 503 4567', 'HR'],  // Lancelot Telecom
    ['097 513 4567', 'HR'],  // Telefocus
    ['+385 98 034 567', 'HR'],
    ['38598034567', 'HR'],  // the calling code without +
    ['01 2345 678', 'HR'],  // a landline
    ['09803456', 'HR'],  // a digit short
    ['690 034 5678', 'GR'],  // BWS
    ['690 634 5678', 'GR'],  // Nova
    ['691 234 5678', 'GR'],  // M-STAT
    ['694 034 5678', 'GR'],  // Vodafone
    ['695 434 5678', 'GR'],  // OTE
    ['697 034 5678', 'GR'],  // Cosmote
    ['685 034 5678', 'GR'],  // a mobile range Google names no carrier for
    ['+30 690 034 5678', 'GR'],
    ['306900345678', 'GR'],  // the calling code without +
    ['21 2345 6789', 'GR'],  // a landline
    ['690034567', 'GR'],  // a digit short
    ['69003456785', 'GR'],  // a digit too many
    ['319 045 6789', 'IT'],  // Intermatica
    ['320 045 6789', 'IT'],  // WIND
    ['330 045 6789', 'IT'],  // TIM
    ['340 045 6789', 'IT'],  // Vodafone
    ['373 045 6789', 'IT'],  // 3 Italia
    ['378 045 6789', 'IT'],  // spusu
    ['310 045 6789', 'IT'],  // a mobile range Google names no carrier for
    ['+39 319 045 6789', 'IT'],
    ['393190456789', 'IT'],  // the calling code without +
    ['02 1234 5678', 'IT'],  // a landline
    ['319045678', 'IT'],  // a digit short
    ['31904567895', 'IT'],  // a digit too many
    ['169 345 678', 'PT'],  // NOS
    ['639 245 678', 'PT'],  // MEO
    ['910 045 678', 'PT'],  // Vodafone
    ['920 045 678', 'PT'],  // Lycamobile
    ['923 345 678', 'PT'],  // Digi Communications
    ['923 445 678', 'PT'],  // G9 Telecom
    ['920 645 678', 'PT'],  // a mobile range Google names no carrier for
    ['+351 169 345 678', 'PT'],
    ['351169345678', 'PT'],  // the calling code without +
    ['21 234 5678', 'PT'],  // a landline
    ['16934567', 'PT'],  // a digit short
    ['1693456785', 'PT'],  // a digit too many
    ['060 034567', 'RS'],  // A1
    ['062 034567', 'RS'],  // Telenor
    ['064 034567', 'RS'],  // Telekom Srbija a.d.
    ['067 1034567', 'RS'],  // Ringtel
    ['067 8034567', 'RS'],  // Vectone Mobile
    ['067 0034567', 'RS'],  // a mobile range Google names no carrier for
    ['+381 60 034567', 'RS'],
    ['38160034567', 'RS'],  // the calling code without +
    ['010 234567', 'RS'],  // a landline
    ['06003456', 'RS'],  // a digit short
    ['030 004 567', 'SI'],  // A1
    ['031 004 567', 'SI'],  // Telekom Slovenije
    ['064 004 567', 'SI'],  // T-2
    ['065 104 567', 'SI'],  // SŽ - Infrastruktura
    ['065 564 567', 'SI'],  // Sloexport
    ['065 604 567', 'SI'],  // SoftNet
    ['+386 30 004 567', 'SI'],
    ['38630004567', 'SI'],  // the calling code without +
    ['(01) 234 56 78', 'SI'],  // a landline
    ['03000456', 'SI'],  // a digit short
    ['0300045675', 'SI'],  // a digit too many
    ['600 04 56 78', 'ES'],  // Vodafone
    ['601 64 56 78', 'ES'],  // Orange
    ['602 04 56 78', 'ES'],  // Lycamobile
    ['602 24 56 78', 'ES'],  // Oceans
    ['602 44 56 78', 'ES'],  // Yoigo
    ['602 74 56 78', 'ES'],  // Lebara
    ['621 74 56 78', 'ES'],  // a mobile range Google names no carrier for
    ['+34 600 04 56 78', 'ES'],
    ['34600045678', 'ES'],  // the calling code without +
    ['810 12 34 56', 'ES'],  // a landline
    ['60004567', 'ES'],  // a digit short
    ['6000456785', 'ES'],  // a digit too many
    ['0650 23456', 'AT'],  // T-Mobile AT
    ['0653 23456', 'AT'],  // A1 TA
    ['0660 23456', 'AT'],  // Three
    ['0670 23456', 'AT'],  // spusu
    ['0697 23456', 'AT'],  // AirGSM
    ['0651 23456', 'AT'],  // a mobile range Google names no carrier for
    ['+43 650 23456', 'AT'],
    ['4365023456', 'AT'],  // the calling code without +
    ['01 234567890', 'AT'],  // a landline
    ['0451 00 12 34', 'BE'],  // DIGI Communications
    ['0455 00 12 34', 'BE'],  // VOO
    ['0456 00 12 34', 'BE'],  // Proximus
    ['0458 00 12 34', 'BE'],  // Citymesh
    ['0461 80 12 34', 'BE'],  // N.M.B.S.
    ['0463 00 12 34', 'BE'],  // Lancelot Telecom
    ['0450 00 12 34', 'BE'],  // a mobile range Google names no carrier for
    ['+32 451 00 12 34', 'BE'],
    ['32451001234', 'BE'],  // the calling code without +
    ['012 34 56 78', 'BE'],  // a landline
    ['045100123', 'BE'],  // a digit short
    ['04510012345', 'BE'],  // a digit too many
    ['06 00 04 56 78', 'FR'],  // Free Mobile
    ['06 00 14 56 78', 'FR'],  // Orange France
    ['06 00 24 56 78', 'FR'],  // SFR
    ['06 00 34 56 78', 'FR'],  // Bouygues
    ['06 00 44 56 78', 'FR'],  // OUTREMER TELECOM
    ['06 00 54 56 78', 'FR'],  // Only (Telco OI)
    ['06 41 74 56 78', 'FR'],  // a mobile range Google names no carrier for
    ['+33 6 00 04 56 78', 'FR'],
    ['33600045678', 'FR'],  // the calling code without +
    ['01 23 45 67 89', 'FR'],  // a landline
    ['060004567', 'FR'],  // a digit short
    ['06000456785', 'FR'],  // a digit too many
    ['0160 3456789', 'DE'],  // T-Mobile
    ['0162 3456789', 'DE'],  // Vodafone
    ['0163 3456789', 'DE'],  // Eplus
    ['0176 3456789', 'DE'],  // O2
    ['01521 3456789', 'DE'],  // Vodafone/Lycamobile
    ['01529 3456789', 'DE'],  // Vodafone/Truphone
    ['015003 456789', 'DE'],  // a mobile range Google names no carrier for
    ['+49 160 3456789', 'DE'],
    ['491603456789', 'DE'],  // the calling code without +
    ['030 123456', 'DE'],  // a landline
    ['0160345678', 'DE'],  // a digit short
    ['621 023 456', 'LU'],  // POST
    ['655 023 456', 'LU'],  // MTX
    ['661 023 456', 'LU'],  // Orange
    ['671 023 456', 'LU'],  // JOIN
    ['691 023 456', 'LU'],  // Tango
    ['656 023 456', 'LU'],  // a mobile range Google names no carrier for
    ['+352 621 023 456', 'LU'],
    ['352621023456', 'LU'],  // the calling code without +
    ['27 12 34 56', 'LU'],  // a landline
    ['62102345', 'LU'],  // a digit short
    ['6210234565', 'LU'],  // a digit too many
    ['06 10045678', 'NL'],  // KPN
    ['06 11045678', 'NL'],  // Vodafone Libertel B.V.
    ['06 14045678', 'NL'],  // Odido
    ['06 35145678', 'NL'],  // Glotell B.V (V-Tell NL)
    ['06 35245678', 'NL'],  // Lancelot
    ['06 35745678', 'NL'],  // ASPIDER Solutions Nederland B.V.
    ['06 32045678', 'NL'],  // a mobile range Google names no carrier for
    ['+31 6 10045678', 'NL'],
    ['31610045678', 'NL'],  // the calling code without +
    ['010 123 4567', 'NL'],  // a landline
    ['061004567', 'NL'],  // a digit short
    ['06100456785', 'NL'],  // a digit too many
    ['068 003 45 67', 'CH'],  // Swisscom
    ['076 003 45 67', 'CH'],  // Sunrise
    ['077 803 45 67', 'CH'],  // BeeOne Communications
    ['077 883 45 67', 'CH'],  // Vectone Mobile Limited (Mundio)
    ['077 903 45 67', 'CH'],  // Lycamobile
    ['078 003 45 67', 'CH'],  // Salt
    ['075 013 45 67', 'CH'],  // a mobile range Google names no carrier for
    ['+41 68 003 45 67', 'CH'],
    ['41680034567', 'CH'],  // the calling code without +
    ['021 234 56 78', 'CH'],  // a landline
    ['068003456', 'CH'],  // a digit short
    ['06800345675', 'CH'],  // a digit too many
    ['0191 023 4567', 'KP'],  // Koryolink
    ['0193 023 4567', 'KP'],  // KPTC
    ['+850 191 023 4567', 'KP'],
    ['8501910234567', 'KP'],  // the calling code without +
    ['02 123 4567', 'KP'],  // a landline
    ['0191023456', 'KP'],  // a digit short
    ['019102345675', 'KP'],  // a digit too many
    ['(264) 235-1234', 'AI'],  // Google names no carrier
    ['+1 264-235-1234', 'AI'],
    ['12642351234', 'AI'],  // the calling code without +
    ['(264) 461-2345', 'AI'],  // a landline
    ['264235123', 'AI'],  // a digit short
    ['26423512345', 'AI'],  // a digit too many
    ['(268) 464-1234', 'AG'],  // Google names no carrier
    ['+1 268-464-1234', 'AG'],
    ['12684641234', 'AG'],  // the calling code without +
    ['(268) 460-1234', 'AG'],  // a landline
    ['268464123', 'AG'],  // a digit short
    ['26846412345', 'AG'],  // a digit too many
    ['290 0234', 'AW'],  // Digicel
    ['560 0234', 'AW'],  // SETAR
    ['622 0234', 'AW'],  // MIO Wireless
    ['691 0234', 'AW'],  // a mobile range Google names no carrier for
    ['+297 290 0234', 'AW'],
    ['2972900234', 'AW'],  // the calling code without +
    ['521 2345', 'AW'],  // a landline
    ['290023', 'AW'],  // a digit short
    ['29002345', 'AW'],  // a digit too many
    ['318 1234', 'BQ'],  // Telcell
    ['319 1234', 'BQ'],  // Chippie
    ['416 9234', 'BQ'],  // Satel
    ['700 0234', 'BQ'],  // Digicel
    ['770 0234', 'BQ'],  // Kla
    ['+599 318 1234', 'BQ'],
    ['5993181234', 'BQ'],  // the calling code without +
    ['715 1234', 'BQ'],  // a landline
    ['318123', 'BQ'],  // a digit short
    ['31812345', 'BQ'],  // a digit too many
    ['(345) 323-1234', 'KY'],  // Digicel
    ['(345) 923-1234', 'KY'],  // a mobile range Google names no carrier for
    ['+1 345-323-1234', 'KY'],
    ['13453231234', 'KY'],  // the calling code without +
    ['(345) 222-1234', 'KY'],  // a landline
    ['345323123', 'KY'],  // a digit short
    ['34532312345', 'KY'],  // a digit too many
    ['9 510 1234', 'CW'],  // Chippie
    ['9 570 1234', 'CW'],  // Antelecom
    ['9 650 1234', 'CW'],  // Digicel
    ['+599 9 510 1234', 'CW'],
    ['59995101234', 'CW'],  // the calling code without +
    ['9 435 1234', 'CW'],  // a landline
    ['9510123', 'CW'],  // a digit short
    ['951012345', 'CW'],  // a digit too many
    ['(473) 403-1234', 'GD'],  // Google names no carrier
    ['+1 473-403-1234', 'GD'],
    ['14734031234', 'GD'],  // the calling code without +
    ['(473) 269-1234', 'GD'],  // a landline
    ['473403123', 'GD'],  // a digit short
    ['47340312345', 'GD'],  // a digit too many
    ['0690 00 12 34', 'GP'],  // SFR/Rife
    ['0690 10 12 34', 'GP'],  // UTS
    ['0690 20 12 34', 'GP'],  // Digicel
    ['0690 30 12 34', 'GP'],  // Orange
    ['0709 00 12 34', 'GP'],  // Free Caraïbe
    ['+590 690 00 12 34', 'GP'],
    ['590690001234', 'GP'],  // the calling code without +
    ['0590 20 12 34', 'GP'],  // a landline
    ['069000123', 'GP'],  // a digit short
    ['06900012345', 'GP'],  // a digit too many
    ['0696 00 12 34', 'MQ'],  // SFR Caraibe
    ['0696 10 12 34', 'MQ'],  // Digicel
    ['0696 20 12 34', 'MQ'],  // Orange
    ['0709 10 12 34', 'MQ'],  // Free Caraïbe
    ['0697 00 12 34', 'MQ'],  // a mobile range Google names no carrier for
    ['+596 696 00 12 34', 'MQ'],
    ['596696001234', 'MQ'],  // the calling code without +
    ['0596 30 12 34', 'MQ'],  // a landline
    ['069600123', 'MQ'],  // a digit short
    ['06960012345', 'MQ'],  // a digit too many
    ['(664) 392-3456', 'MS'],  // Digicel
    ['(664) 492-3456', 'MS'],  // a mobile range Google names no carrier for
    ['+1 664-392-3456', 'MS'],
    ['16643923456', 'MS'],  // the calling code without +
    ['(664) 491-2345', 'MS'],  // a landline
    ['664392345', 'MS'],  // a digit short
    ['66439234565', 'MS'],  // a digit too many
    ['(787) 434-5678', 'PR'],  // CENTENNIAL
    ['(939) 334-5678', 'PR'],  // Claro
    ['(787) 234-5678', 'PR'],  // a mobile range Google names no carrier for
    ['+1 787-434-5678', 'PR'],
    ['17874345678', 'PR'],  // the calling code without +
    ['787434567', 'PR'],  // a digit short
    ['78743456785', 'PR'],  // a digit too many
    ['0690 00 12 34', 'BL'],  // SFR/Rife
    ['0690 10 12 34', 'BL'],  // UTS
    ['0690 20 12 34', 'BL'],  // Digicel
    ['0690 30 12 34', 'BL'],  // Orange
    ['0709 00 12 34', 'BL'],  // Free Caraïbe
    ['+590 690 00 12 34', 'BL'],
    ['590690001234', 'BL'],  // the calling code without +
    ['0590 27 12 34', 'BL'],  // a landline
    ['069000123', 'BL'],  // a digit short
    ['06900012345', 'BL'],  // a digit too many
    ['(869) 665-2917', 'KN'],  // Cable & Wireless
    ['(869) 765-2917', 'KN'],  // Digicel
    ['+1 869-665-2917', 'KN'],
    ['18696652917', 'KN'],  // the calling code without +
    ['(869) 236-1234', 'KN'],  // a landline
    ['869665291', 'KN'],  // a digit short
    ['86966529175', 'KN'],  // a digit too many
    ['(758) 284-5678', 'LC'],  // Cable & Wireless
    ['+1 758-284-5678', 'LC'],
    ['17582845678', 'LC'],  // the calling code without +
    ['(758) 430-5678', 'LC'],  // a landline
    ['758284567', 'LC'],  // a digit short
    ['75828456785', 'LC'],  // a digit too many
    ['0690 00 12 34', 'MF'],  // SFR/Rife
    ['0690 10 12 34', 'MF'],  // UTS
    ['0690 20 12 34', 'MF'],  // Digicel
    ['0690 30 12 34', 'MF'],  // Orange
    ['0709 00 12 34', 'MF'],  // Free Caraïbe
    ['+590 690 00 12 34', 'MF'],
    ['590690001234', 'MF'],  // the calling code without +
    ['0590 27 12 34', 'MF'],  // a landline
    ['069000123', 'MF'],  // a digit short
    ['06900012345', 'MF'],  // a digit too many
    ['(784) 430-1234', 'VC'],  // AT&T
    ['(784) 530-1234', 'VC'],  // Digicel
    ['+1 784-430-1234', 'VC'],
    ['17844301234', 'VC'],  // the calling code without +
    ['(784) 266-1234', 'VC'],  // a landline
    ['784430123', 'VC'],  // a digit short
    ['78443012345', 'VC'],  // a digit too many
    ['(721) 520-5678', 'SX'],  // Google names no carrier
    ['+1 721-520-5678', 'SX'],
    ['17215205678', 'SX'],  // the calling code without +
    ['(721) 542-5678', 'SX'],  // a landline
    ['721520567', 'SX'],  // a digit short
    ['72152056785', 'SX'],  // a digit too many
    ['(649) 231-1234', 'TC'],  // C&W
    ['(649) 331-1234', 'TC'],  // Digicel
    ['(649) 431-1234', 'TC'],  // Islandcom
    ['+1 649-231-1234', 'TC'],
    ['16492311234', 'TC'],  // the calling code without +
    ['(649) 712-1234', 'TC'],  // a landline
    ['649231123', 'TC'],  // a digit short
    ['64923112345', 'TC'],  // a digit too many
    ['(284) 300-1234', 'VG'],  // Digicel
    ['+1 284-300-1234', 'VG'],
    ['12843001234', 'VG'],  // the calling code without +
    ['(284) 229-1234', 'VG'],  // a landline
    ['284300123', 'VG'],  // a digit short
    ['28430012345', 'VG'],  // a digit too many
    ['(340) 642-1234', 'VI'],  // Google names no carrier; a mobile or landline range
    ['+1 340-642-1234', 'VI'],
    ['13406421234', 'VI'],  // the calling code without +
    ['340642123', 'VI'],  // a digit short
    ['34064212345', 'VI'],  // a digit too many
    ['50234', 'FK'],  // Sure South Atlantic Limited
    ['+500 50234', 'FK'],
    ['50050234', 'FK'],  // the calling code without +
    ['31234', 'FK'],  // a landline
    ['5023', 'FK'],  // a digit short
    ['502345', 'FK'],  // a digit too many
    ['0694 00 12 34', 'GF'],  // SFR
    ['0694 20 12 34', 'GF'],  // Orange
    ['0694 90 12 34', 'GF'],  // Digicel
    ['0709 30 12 34', 'GF'],  // Free Caraibe
    ['0694 10 12 34', 'GF'],  // a mobile range Google names no carrier for
    ['+594 694 00 12 34', 'GF'],
    ['594694001234', 'GF'],  // the calling code without +
    ['0594 10 12 34', 'GF'],  // a landline
    ['069400123', 'GF'],  // a digit short
    ['06940012345', 'GF'],  // a digit too many
    ['(441) 270-1234', 'BM'],  // Cellular One
    ['(441) 370-1234', 'BM'],  // Mobility
    ['+1 441-270-1234', 'BM'],
    ['14412701234', 'BM'],  // the calling code without +
    ['(441) 412-3456', 'BM'],  // a landline
    ['441270123', 'BM'],  // a digit short
    ['44127012345', 'BM'],  // a digit too many
    ['20 02 34', 'GL'],  // TELE Greenland A/S
    ['+299 20 02 34', 'GL'],
    ['299200234', 'GL'],  // the calling code without +
    ['32 10 00', 'GL'],  // a landline
    ['20023', 'GL'],  // a digit short
    ['2002345', 'GL'],  // a digit too many
    ['040 02 34', 'PM'],  // Globaltel
    ['042 02 34', 'PM'],  // Orange
    ['043 02 34', 'PM'],  // Diabolocom
    ['050 02 34', 'PM'],  // Keyyo
    ['055 02 34', 'PM'],  // SPM Telecom
    ['056 02 34', 'PM'],  // Kav El International
    ['020 02 34', 'PM'],  // a mobile range Google names no carrier for
    ['+508 40 02 34', 'PM'],
    ['508400234', 'PM'],  // the calling code without +
    ['040023', 'PM'],  // a digit short
    ['04002345', 'PM'],  // a digit too many
    ['50.02.34', 'NC'],  // OPT-NC
    ['+687 50.02.34', 'NC'],
    ['687500234', 'NC'],  // the calling code without +
    ['20.12.34', 'NC'],  // a landline
    ['50023', 'NC'],  // a digit short
    ['5002345', 'NC'],  // a digit too many
    ['(671) 200-1234', 'GU'],  // Google names no carrier; a mobile or landline range
    ['+1 671-200-1234', 'GU'],
    ['16712001234', 'GU'],  // the calling code without +
    ['671200123', 'GU'],  // a digit short
    ['67120012345', 'GU'],  // a digit too many
    ['235-0234', 'MH'],  // National Telecommunications Authority
    ['+692 235-0234', 'MH'],
    ['6922350234', 'MH'],  // the calling code without +
    ['247-1234', 'MH'],  // a landline
    ['235023', 'MH'],  // a digit short
    ['23502345', 'MH'],  // a digit too many
    ['320 1234', 'FM'],  // FSMTC
    ['960 0234', 'FM'],  // BOOM!
    ['360 2234', 'FM'],  // a mobile range Google names no carrier for
    ['+691 320 1234', 'FM'],
    ['6913201234', 'FM'],  // the calling code without +
    ['320123', 'FM'],  // a digit short
    ['32012345', 'FM'],  // a digit too many
    ['222 0234', 'NR'],  // NEOTEL
    ['553 0234', 'NR'],  // Digicel
    ['555 0234', 'NR'],  // a mobile range Google names no carrier for
    ['+674 222 0234', 'NR'],
    ['6742220234', 'NR'],  // the calling code without +
    ['444 1234', 'NR'],  // a landline
    ['222023', 'NR'],  // a digit short
    ['22202345', 'NR'],  // a digit too many
    ['(670) 234-5678', 'MP'],  // Google names no carrier; a mobile or landline range
    ['+1 670-234-5678', 'MP'],
    ['16702345678', 'MP'],  // the calling code without +
    ['670234567', 'MP'],  // a digit short
    ['67023456785', 'MP'],  // a digit too many
    ['450 0234', 'PW'],  // PMCI
    ['770 0234', 'PW'],  // PalauCel
    ['880 0234', 'PW'],  // PalauTel
    ['620 0234', 'PW'],  // a mobile range Google names no carrier for
    ['+680 450 0234', 'PW'],
    ['6804500234', 'PW'],  // the calling code without +
    ['277 1234', 'PW'],  // a landline
    ['450023', 'PW'],  // a digit short
    ['45002345', 'PW'],  // a digit too many
    ['(684) 733-1234', 'AS'],  // ASTCA
    ['+1 684-733-1234', 'AS'],
    ['16847331234', 'AS'],  // the calling code without +
    ['(684) 622-1234', 'AS'],  // a landline
    ['684733123', 'AS'],  // a digit short
    ['68473312345', 'AS'],  // a digit too many
    ['87 00 34 56', 'PF'],  // Vini
    ['88 00 34 56', 'PF'],  // Viti
    ['89 00 34 56', 'PF'],  // Vodafone
    ['+689 87 00 34 56', 'PF'],
    ['68987003456', 'PF'],  // the calling code without +
    ['40 41 23 45', 'PF'],  // a landline
    ['8700345', 'PF'],  // a digit short
    ['870034565', 'PF'],  // a digit too many
    ['888 1012', 'NU'],  // Telecom Niue
    ['+683 888 1012', 'NU'],
    ['6838881012', 'NU'],  // the calling code without +
    ['7012', 'NU'],  // a landline
    ['888101', 'NU'],  // a digit short
    ['88810125', 'NU'],  // a digit too many
    ['7290', 'TK'],  // Teletok telecommunications
    ['+690 7290', 'TK'],
    ['6907290', 'TK'],  // the calling code without +
    ['3101', 'TK'],  // a landline
    ['729', 'TK'],  // a digit short
    ['90 0234', 'TV'],  // Tuvalu Telecom
    ['+688 90 0234', 'TV'],
    ['688900234', 'TV'],  // the calling code without +
    ['20 123', 'TV'],  // a landline
    ['90023', 'TV'],  // a digit short
    ['9002345', 'TV'],  // a digit too many
    ['72 02 34', 'WF'],  // Service des Postes et Télécommunications
    ['+681 72 02 34', 'WF'],
    ['681720234', 'WF'],  // the calling code without +
    ['72023', 'WF'],  // a digit short
    ['7202345', 'WF'],  // a digit too many
    ['0400 045 678', 'CX'],  // Telstra
    ['0401 045 678', 'CX'],  // Optus
    ['0404 045 678', 'CX'],  // Vodafone
    ['0420 045 678', 'CX'],  // Symbio Networks
    ['0420 145 678', 'CX'],  // Pivotel Satellite
    ['0440 045 678', 'CX'],  // Aazad distribution discretionary trust
    ['0444 045 678', 'CX'],  // a mobile range Google names no carrier for
    ['+61 400 045 678', 'CX'],
    ['61400045678', 'CX'],  // the calling code without +
    ['(08) 9164 1234', 'CX'],  // a landline
    ['040004567', 'CX'],  // a digit short
    ['04000456785', 'CX'],  // a digit too many
    ['0400 045 678', 'CC'],  // Telstra
    ['0401 045 678', 'CC'],  // Optus
    ['0404 045 678', 'CC'],  // Vodafone
    ['0420 045 678', 'CC'],  // Symbio Networks
    ['0420 145 678', 'CC'],  // Pivotel Satellite
    ['0440 045 678', 'CC'],  // Aazad distribution discretionary trust
    ['0444 045 678', 'CC'],  // a mobile range Google names no carrier for
    ['+61 400 045 678', 'CC'],
    ['61400045678', 'CC'],  // the calling code without +
    ['(08) 9162 1234', 'CC'],  // a landline
    ['040004567', 'CC'],  // a digit short
    ['04000456785', 'CC'],  // a digit too many
    ['021 034 567', 'NZ'],  // Vodafone
    ['026 034 567', 'NZ'],  // 2degrees
    ['026 134 567', 'NZ'],  // Spark
    ['020 103 4567', 'NZ'],  // Callplus
    ['020 303 4567', 'NZ'],  // Voyager Internet Limted
    ['020 403 4567', 'NZ'],  // Sure (Guernsey) New Zealand Limited
    ['026 534 567', 'NZ'],  // a mobile range Google names no carrier for
    ['+64 21 034 567', 'NZ'],
    ['6421034567', 'NZ'],  // the calling code without +
    ['03 234 5678', 'NZ'],  // a landline
    ['02103456', 'NZ'],  // a digit short
    ['1 40234', 'NF'],  // REACH
    ['3 50234', 'NF'],  // Norfolk Telecom
    ['+672 1 40234', 'NF'],
    ['672140234', 'NF'],  // the calling code without +
    ['10 6609', 'NF'],  // a landline
    ['1402345', 'NF'],  // a digit too many
    ['8 025 501-19-11', 'BY'],  // life:)
    ['8 029 101-19-11', 'BY'],  // Velcom
    ['8 029 201-19-11', 'BY'],  // MTS
    ['8 029 401-19-11', 'BY'],  // Belcel
    ['+375 25 501-19-11', 'BY'],
    ['375255011911', 'BY'],  // the calling code without +
    ['8 0152 45-09-11', 'BY'],  // a landline
    ['25501191', 'BY'],  // a digit short
    ['2550119115', 'BY'],  // a digit too many
    ['043 002 345', 'BG'],  // Google names no carrier
    ['+359 43 002 345', 'BG'],
    ['35943002345', 'BG'],  // the calling code without +
    ['02 123 456', 'BG'],  // a landline
    ['04300234', 'BG'],  // a digit short
    ['0430023455', 'BG'],  // a digit too many
    ['039 003 4567', 'UA'],  // Kyivstar
    ['050 003 4567', 'UA'],  // Vodafone
    ['063 003 4567', 'UA'],  // lifecell
    ['079 003 4567', 'UA'],  // J&Y
    ['091 003 4567', 'UA'],  // TriMob
    ['092 003 4567', 'UA'],  // PEOPLEnet
    ['071 003 4567', 'UA'],  // a mobile range Google names no carrier for
    ['+380 39 003 4567', 'UA'],
    ['380390034567', 'UA'],  // the calling code without +
    ['03112 34567', 'UA'],  // a landline
    ['039003456', 'UA'],  // a digit short
    ['03900345675', 'UA'],  // a digit too many
    ['5000 4567', 'EE'],  // Telia Eesti AS
    ['5450 4567', 'EE'],  // Elisa
    ['5500 4567', 'EE'],  // Tele 2
    ['8900 4567', 'EE'],  // a mobile range Google names no carrier for
    ['+372 5000 4567', 'EE'],
    ['37250004567', 'EE'],  // the calling code without +
    ['321 2345', 'EE'],  // a landline
    ['500045675', 'EE'],  // a digit too many
    ['21 02 34', 'FO'],  // Faroese Telecom
    ['50 02 34', 'FO'],  // Vodafone
    ['+298 21 02 34', 'FO'],
    ['298210234', 'FO'],  // the calling code without +
    ['20 12 34', 'FO'],  // a landline
    ['21023', 'FO'],  // a digit short
    ['2102345', 'FO'],  // a digit too many
    ['07781 123456', 'GG'],  // Sure
    ['07839 123456', 'GG'],  // Airtel
    ['07911 123456', 'GG'],  // JT
    ['+44 7781 123456', 'GG'],
    ['447781123456', 'GG'],  // the calling code without +
    ['01481 256789', 'GG'],  // a landline
    ['0778112345', 'GG'],  // a digit short
    ['077811234565', 'GG'],  // a digit too many
    ['611 0234', 'IS'],  // Vodafone
    ['630 0234', 'IS'],  // IMC
    ['632 0234', 'IS'],  // Tismi
    ['636 0234', 'IS'],  // Öryggisfjarskipti
    ['644 0234', 'IS'],  // Nova
    ['647 0234', 'IS'],  // Síminn
    ['+354 611 0234', 'IS'],
    ['3546110234', 'IS'],  // the calling code without +
    ['410 1234', 'IS'],  // a landline
    ['611023', 'IS'],  // a digit short
    ['61102345', 'IS'],  // a digit too many
    ['083 002 3456', 'IE'],  // 3
    ['085 002 3456', 'IE'],  // Meteor
    ['086 002 3456', 'IE'],  // O2
    ['087 002 3456', 'IE'],  // Vodafone
    ['088 002 3456', 'IE'],  // eMobile
    ['089 002 3456', 'IE'],  // Eircom
    ['082 202 3456', 'IE'],  // a mobile range Google names no carrier for
    ['+353 83 002 3456', 'IE'],
    ['353830023456', 'IE'],  // the calling code without +
    ['(022) 12345', 'IE'],  // a landline
    ['083002345', 'IE'],  // a digit short
    ['08300234565', 'IE'],  // a digit too many
    ['07620 123456', 'IM'],  // Manx Telecom
    ['07524 123456', 'IM'],  // a mobile range Google names no carrier for
    ['+44 7620 123456', 'IM'],
    ['447620123456', 'IM'],  // the calling code without +
    ['01624 756789', 'IM'],  // a landline
    ['0762012345', 'IM'],  // a digit short
    ['076201234565', 'IM'],  // a digit too many
    ['07509 712345', 'JE'],  // JT
    ['07700 712345', 'JE'],  // Sure
    ['07829 712345', 'JE'],  // Airtel
    ['+44 7509 712345', 'JE'],
    ['447509712345', 'JE'],  // the calling code without +
    ['01534 456789', 'JE'],  // a landline
    ['0750971234', 'JE'],  // a digit short
    ['075097123455', 'JE'],  // a digit too many
    ['20 004 567', 'LV'],  // Tele2
    ['20 104 567', 'LV'],  // Bite Latvia
    ['20 204 567', 'LV'],  // LMT
    ['20 944 567', 'LV'],  // Triatel
    ['22 854 567', 'LV'],  // UNISTARS
    ['20 904 567', 'LV'],  // a mobile range Google names no carrier for
    ['+371 20 004 567', 'LV'],
    ['37120004567', 'LV'],  // the calling code without +
    ['63 123 456', 'LV'],  // a landline
    ['2000456', 'LV'],  // a digit short
    ['200045675', 'LV'],  // a digit too many
    ['(0-600) 04567', 'LT'],  // Tele 2
    ['(0-610) 04567', 'LT'],  // Telia
    ['(0-630) 04567', 'LT'],  // BITĖ
    ['(0-663) 24567', 'LT'],  // Lancelot Telecom
    ['(0-663) 34567', 'LT'],  // a mobile range Google names no carrier for
    ['+370 600 04567', 'LT'],
    ['37060004567', 'LT'],  // the calling code without +
    ['(0-312) 34567', 'LT'],  // a landline
    ['06000456', 'LT'],  // a digit short
    ['0600045675', 'LT'],  // a digit too many
    ['40 00 45 67', 'SJ'],  // telia
    ['40 04 45 67', 'SJ'],  // telenor norge
    ['40 25 45 67', 'SJ'],  // sierra wireless
    ['40 65 45 67', 'SJ'],  // telia telecom solution
    ['40 66 45 67', 'SJ'],  // Billity
    ['40 67 45 67', 'SJ'],  // nextgentel
    ['46 99 45 67', 'SJ'],  // a mobile range Google names no carrier for
    ['+47 40 00 45 67', 'SJ'],
    ['4740004567', 'SJ'],  // the calling code without +
    ['79 12 34 56', 'SJ'],  // a landline
    ['4000456', 'SJ'],  // a digit short
    ['400045675', 'SJ'],  // a digit too many
    ['07106 123456', 'GB'],  // O2
    ['07300 123456', 'GB'],  // EE
    ['07305 123456', 'GB'],  // Virgin Mobile
    ['07340 123456', 'GB'],  // Vodafone
    ['07343 123456', 'GB'],  // Lebara
    ['07356 123456', 'GB'],  // Gamma Telecom
    ['07100 123456', 'GB'],  // a mobile range Google names no carrier for
    ['+44 7106 123456', 'GB'],
    ['447106123456', 'GB'],  // the calling code without +
    ['0121 234 5678', 'GB'],  // a landline
    ['0710612345', 'GB'],  // a digit short
    ['071061234565', 'GB'],  // a digit too many
    ['040 045678', 'AX'],  // Telia
    ['041 045678', 'AX'],  // DNA
    ['043 245678', 'AX'],  // Nord Connect SIA
    ['045 145678', 'AX'],  // Elisa
    ['045 445678', 'AX'],  // Nokia
    ['045 545678', 'AX'],  // Suomen Virveverkko
    ['043 045678', 'AX'],  // a mobile range Google names no carrier for
    ['+358 40 045678', 'AX'],
    ['35840045678', 'AX'],  // the calling code without +
    ['018 1234567', 'AX'],  // a landline
    ['061 003 456', 'BA'],  // BH Telecom
    ['063 003 456', 'BA'],  // HT ERONET
    ['065 003-456', 'BA'],  // m:tel
    ['+387 61 003 456', 'BA'],
    ['38761003456', 'BA'],  // the calling code without +
    ['030 212-345', 'BA'],  // a landline
    ['06100345', 'BA'],  // a digit short
    ['0610034565', 'BA'],  // a digit too many
    ['51003456', 'GI'],  // Gibfibre
    ['54003456', 'GI'],  // GibTel
    ['60103456', 'GI'],  // Melmasti
    ['+350 51003456', 'GI'],
    ['35051003456', 'GI'],  // the calling code without +
    ['200 12345', 'GI'],  // a landline
    ['5100345', 'GI'],  // a digit short
    ['510034565', 'GI'],  // a digit too many
    ['319 045 6789', 'VA'],  // Intermatica
    ['320 045 6789', 'VA'],  // WIND
    ['330 045 6789', 'VA'],  // TIM
    ['340 045 6789', 'VA'],  // Vodafone
    ['373 045 6789', 'VA'],  // 3 Italia
    ['378 045 6789', 'VA'],  // spusu
    ['310 045 6789', 'VA'],  // a mobile range Google names no carrier for
    ['+39 319 045 6789', 'VA'],
    ['393190456789', 'VA'],  // the calling code without +
    ['06 6981 2345', 'VA'],  // a landline
    ['319045678', 'VA'],  // a digit short
    ['31904567895', 'VA'],  // a digit too many
    ['043 001 234', 'XK'],  // IPKO
    ['044 001 234', 'XK'],  // vala
    ['045 501 234', 'XK'],  // Z Mobile
    ['047 001 234', 'XK'],  // mts d.o.o.
    ['045 001 234', 'XK'],  // a mobile range Google names no carrier for
    ['+383 43 001 234', 'XK'],
    ['38343001234', 'XK'],  // the calling code without +
    ['028 012 345', 'XK'],  // a landline
    ['04300123', 'XK'],  // a digit short
    ['0430012345', 'XK'],  // a digit too many
    ['7210 1234', 'MT'],  // GO Mobile
    ['7700 1234', 'MT'],  // Melita Mobile
    ['9200 1234', 'MT'],  // epic
    ['9697 1234', 'MT'],  // a mobile range Google names no carrier for
    ['+356 7210 1234', 'MT'],
    ['35672101234', 'MT'],  // the calling code without +
    ['2100 1234', 'MT'],  // a landline
    ['7210123', 'MT'],  // a digit short
    ['721012345', 'MT'],  // a digit too many
    ['060 003 456', 'ME'],  // m:tel
    ['063 003 456', 'ME'],  // Telenor
    ['066 003 456', 'ME'],  // Telekom
    ['+382 60 003 456', 'ME'],
    ['38260003456', 'ME'],  // the calling code without +
    ['030 234 567', 'ME'],  // a landline
    ['06000345', 'ME'],  // a digit short
    ['0600034565', 'ME'],  // a digit too many
    ['070 005 678', 'MK'],  // T-Mobile
    ['073 105 678', 'MK'],  // A1
    ['073 705 678', 'MK'],  // MTEL
    ['074 215 678', 'MK'],  // Mobik
    ['079 205 678', 'MK'],  // Lyca Mobile
    ['+389 70 005 678', 'MK'],
    ['38970005678', 'MK'],  // the calling code without +
    ['02 201 2345', 'MK'],  // a landline
    ['07000567', 'MK'],  // a digit short
    ['0700056785', 'MK'],  // a digit too many
    ['61 00 12 12', 'SM'],  // TELENET
    ['66 00 12 12', 'SM'],  // Telecom Italia San Marino
    ['+378 61 00 12 12', 'SM'],
    ['37861001212', 'SM'],  // the calling code without +
    ['0549 886377', 'SM'],  // a landline
    ['6100121', 'SM'],  // a digit short
    ['610012125', 'SM'],  // a digit too many
    ['645 034 567', 'LI'],  // Telecom Liechtenstein
    ['651 034 567', 'LI'],  // Cubic
    ['661 034 567', 'LI'],  // Dimoco
    ['661 134 567', 'LI'],  // FL1
    ['666 034 567', 'LI'],  // Datamobile AG
    ['668 034 567', 'LI'],  // Velos IoT
    ['+423 645 034 567', 'LI'],
    ['423645034567', 'LI'],  // the calling code without +
    ['234 56 78', 'LI'],  // a landline
    ['64503456', 'LI'],  // a digit short
    ['6450345675', 'LI'],  // a digit too many
    ['30 04 56 78', 'MC'],  // Monaco Telecom
    ['+377 30 04 56 78', 'MC'],
    ['37730045678', 'MC'],  // the calling code without +
    ['99 12 34 56', 'MC'],  // a landline
    ['3004567', 'MC'],  // a digit short
    ['300456785', 'MC'],  // a digit too many
    ['20123', 'AC'],  // Sure South Atlantic
    ['+247 20123', 'AC'],
    ['24720123', 'AC'],  // the calling code without +
    ['62889', 'AC'],  // a landline
    ['2012', 'AC'],  // a digit short
    ['201235', 'AC'],  // a digit too many
    ['51234', 'SH'],  // Sure South Atlantic Ltd
    ['50234', 'SH'],  // a mobile range Google names no carrier for
    ['+290 51234', 'SH'],
    ['29051234', 'SH'],  // the calling code without +
    ['22158', 'SH'],  // a landline
    ['5123', 'SH'],  // a digit short
    ['512345', 'SH'],  // a digit too many
    ['8999', 'TA'],  // Google names no carrier
    ['+290 8999', 'TA'],
    ['2908999', 'TA'],  // the calling code without +
    ['899', 'TA'],  // a digit short
    ['89995', 'TA'],  // a digit too many
    ['380 0234', 'IO'],  // Sure Ltd
    ['+246 380 0234', 'IO'],
    ['2463800234', 'IO'],  // the calling code without +
    ['370 9100', 'IO'],  // a landline
    ['380023', 'IO'],  // a digit short
    ['38002345', 'IO'],  // a digit too many
    ['0639 01 23 45', 'YT'],  // Orange
    ['0639 11 23 45', 'YT'],  // SFR
    ['0639 71 23 45', 'YT'],  // Telco OI
    ['+262 639 01 23 45', 'YT'],
    ['262639012345', 'YT'],  // the calling code without +
    ['0269 60 12 34', 'YT'],  // a landline
    ['063901234', 'YT'],  // a digit short
    ['06390123455', 'YT'],  // a digit too many
    ['0692 02 34 56', 'RE'],  // Orange
    ['0692 12 34 56', 'RE'],  // SFR
    ['0692 92 34 56', 'RE'],  // Telco OI
    ['0693 12 34 56', 'RE'],  // ZEOP Mobile
    ['+262 692 02 34 56', 'RE'],
    ['262692023456', 'RE'],  // the calling code without +
    ['0262 16 12 34', 'RE'],  // a landline
    ['069202345', 'RE'],  // a digit short
    ['06920234565', 'RE'],  // a digit too many
    ['06 00 02 34 56', 'EH'],  // Inwi
    ['06 10 02 34 56', 'EH'],  // Maroc Telecom
    ['06 12 02 34 56', 'EH'],  // Orange
    ['06 92 12 34 56', 'EH'],  // Al Hourria Telecom
    ['06 92 02 34 56', 'EH'],  // a mobile range Google names no carrier for
    ['+212 6 00 02 34 56', 'EH'],
    ['212600023456', 'EH'],  // the calling code without +
    ['05 28 81 23 45', 'EH'],  // a landline
    ['060002345', 'EH'],  // a digit short
    ['06000234565', 'EH'],  // a digit too many
];

/**
 * The length of the number's significant digits. When a number is too short or long to be valid,
 * the parser can't take off a trunk prefix such as Tanzania's 0, so it keeps it as a leading zero;
 * that prefix is not counted.
 */
function significantLength(PhoneNumberUtil $util, PhoneNumber $parsed, string $country): int
{
    $significant = $util->getNationalSignificantNumber($parsed);
    $prefix = (string) $util->getMetadataForRegion($country)?->getNationalPrefix();

    return str_starts_with($prefix, '0') && str_starts_with($significant, $prefix)
        ? strlen($significant) - strlen($prefix)
        : strlen($significant);
}

$util = PhoneNumberUtil::getInstance();
$carriers = PhoneNumberToCarrierMapper::getInstance();

$parse = function (string $number, string $country) use ($util): ?PhoneNumber {
    try {
        return $util->parse($number, $country);
    } catch (Throwable) {
        return null;
    }
};

$case = function (string $number, string $country) use ($util, $carriers, $parse): array {
    $parsed = $parse($number, $country);
    $valid = $parsed !== null && $util->isValidNumberForRegion($parsed, $country);
    // A type's lengths are left out when they are the country's general ones; [-1] means none.
    $meta = $util->getMetadataForRegion($country);
    $lengths = $meta->getMobile()->getPossibleLength() ?: $meta->getGeneralDesc()->getPossibleLength();
    $case = [
        'number' => $number,
        'country' => $country,
        'valid' => $valid,
        'mobile' => $valid && in_array($util->getNumberType($parsed), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true),
        'mobile_length' => $parsed !== null
            && $parsed->getCountryCode() === $util->getCountryCodeForRegion($country)
            && in_array(significantLength($util, $parsed, $country), $lengths, true),
    ];
    if ($parsed === null || ! $util->isValidNumber($parsed)) {
        return $case;
    }

    return $case + [
        'e164' => $util->format($parsed, PhoneNumberFormat::E164),
        'international' => $util->format($parsed, PhoneNumberFormat::INTERNATIONAL),
        'national' => $util->format($parsed, PhoneNumberFormat::NATIONAL),
        'rfc3966' => $util->format($parsed, PhoneNumberFormat::RFC3966),
        // 001 is Google's name for services with no country, such as +800.
        'country_of' => ($region = $util->getRegionCodeForNumber($parsed)) === '001' ? null : $region,
        'carrier' => $carriers->getNameForNumber($parsed, 'en') ?: null,
    ];
};

$countries = json_decode((string) file_get_contents(__DIR__.'/../data/countries.json'), true);
$cases = [];
foreach ($countries as $country) {
    foreach ([PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE] as $type) {
        $example = $util->getExampleNumberForType($country['iso2'], $type);
        if ($example === null) {
            continue;
        }
        $cases[] = $case($util->format($example, PhoneNumberFormat::NATIONAL), $country['iso2']);
        $cases[] = $case($util->format($example, PhoneNumberFormat::E164), $country['iso2']);
    }
    $cases[] = $case('12', $country['iso2']);
}
foreach (MORE as [$number, $country]) {
    $cases[] = $case($number, $country);
}

file_put_contents(__DIR__.'/phones.json', json_encode($cases, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
echo count($cases)." numbers in e2e/phones.json\n";
