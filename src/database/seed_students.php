<?php
// Bulk-seeds the real class roster as student accounts (CLI only — this touches real names/roll
// numbers, never expose it as a web endpoint). Run once: php seed_students.php
//
// Default password for every seeded account: student123 (students change it from Settings after login).
// Hostel and room are assigned randomly: room_no is "<Block A-I><Floor+Room>", e.g. C203 = Block C,
// 2nd floor, room 3 (floors: ground=1xx, 1st=2xx, 2nd=3xx, 3rd=4xx, 4 rooms per floor).
// Roll numbers that already have a student_profiles row (e.g. ones created earlier) are skipped.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('seed_students.php can only be run from the command line.');
}

require __DIR__ . '/../core/backend/db.php';
$db = db();

$roster = [
    ['24BCS008', 'ABHINAY SINGH'],
    ['24BCS047', 'BADVELI VARSHITHA'],
    ['24BCS063', 'BUSHIPALLE THARUN REDDY'],
    ['24BCS154', 'MUDAVATH VENU'],
    ['23BCS231', 'SHELKE SAKSHI VISHWAS'],
    ['25BCS002', 'AATISH KUMAR'],
    ['25BCS003', 'AAYUSH GOUND'],
    ['25BCS004', 'AAYUSH KUMAWAT'],
    ['25BCS005', 'ABHAY DHURVE'],
    ['25BCS007', 'ABHIRAM DARBHA'],
    ['25BCS008', 'ABHISHANK JITENDRA SINGH'],
    ['25BCS009', 'ADARSH NATH'],
    ['25BCS010', 'ADBALWAR PANDURANG RAJENDRAKUMAR'],
    ['25BCS011', 'ADITYA NIRANJAN PATIL'],
    ['25BCS012', 'ADITYA PRATAP SINGH'],
    ['25BCS013', 'ADITYA RAI'],
    ['25BCS014', 'ADITYA RAJ DHAKED'],
    ['25BCS015', 'ADITYA SHARMA'],
    ['25BCS016', 'ADITYA YADAV'],
    ['25BCS017', 'AEMAN KHAN'],
    ['25BCS018', 'AGAPATI ABHIRAM'],
    ['25BCS019', 'AKUBATHINI SUMITHSAI CHANDRA'],
    ['25BCS020', 'ALLAM SANTHOSH'],
    ['25BCS021', 'ALOK PRAJAPATI'],
    ['25BCS022', 'AMAN SHEORAN'],
    ['25BCS024', 'AMRUTHALA SUSHANTH'],
    ['25BCS025', 'ANIL POSWAL'],
    ['25BCS026', 'ANMOL GAJANAN PATIL'],
    ['25BCS027', 'ANSHU KANRAR'],
    ['25BCS028', 'ANUBHAV SHARMA'],
    ['25BCS029', 'ARANYA MANDAL'],
    ['25BCS030', 'ARAV PRAJAPAT'],
    ['25BCS031', 'ARJAV JAIN'],
    ['25BCS032', 'ARYAN SRIKANT RAWAS'],
    ['25BCS033', 'ASHUTOSH VERMA'],
    ['25BCS034', 'ASHWIN SINGH'],
    ['25BCS035', 'ATHARV ASHUTOSH KULKARNI'],
    ['25BCS036', 'ATHARV NAWAB'],
    ['25BCS037', 'ATINDRA KUNDU'],
    ['25BCS038', 'AVIK SHARMA'],
    ['25BCS039', 'AVNEESH KUMAR'],
    ['25BCS040', 'AVUNOORI SHIVA SHANKAR'],
    ['25BCS041', 'AYUSH GUPTA'],
    ['25BCS042', 'AYUSH MISHRA'],
    ['25BCS044', 'AYUSH PRASAD'],
    ['25BCS046', 'BAMMIDI YASWANTH'],
    ['25BCS047', 'BELLALA PRAVEEN KUMAR'],
    ['25BCS048', 'BELLAMKONDA VIJWAL'],
    ['25BCS049', 'BHAVESH KAG'],
    ['25BCS050', 'BHAVESH PANDEY'],
    ['25BCS051', 'BHAVYA SINGH'],
    ['25BCS052', 'BISHWAJIT DASH'],
    ['25BCS053', 'BOLLAM ADITHYA'],
    ['25BCS054', 'BURAGAPU YASWANTH KRISHNA'],
    ['25BCS055', 'CHALLA PENCHALA CHAITHANYA'],
    ['25BCS056', 'CHAVDA DEV GANSHYAMKUMAR'],
    ['25BCS057', 'CHEEPATI NITHIN REDDY'],
    ['25BCS058', 'CHINTABATTHINI ANAND BABU'],
    ['25BCS059', 'CHOWDIREDDYGARI HASINI'],
    ['25BCS060', 'DAVE NAIRUTI ALPESH'],
    ['25BCS061', 'DEEKSHITH REDDY KATUKURI'],
    ['25BCS062', 'DEEP RANJAN KUMAR'],
    ['25BCS063', 'DEEPALI'],
    ['25BCS064', 'DEEPENDRA'],
    ['25BCS065', 'DEV VERMA'],
    ['25BCS066', 'DEVAGUPTAPU RAM CHERAN'],
    ['25BCS067', 'DHANANI RUDRA TUSHARBHAI'],
    ['25BCS068', 'DHANRAJ KUMAR'],
    ['25BCS069', 'DHARMANI ADITYA DURGA PRASAD'],
    ['25BCS071', 'DHRUV BOHRA'],
    ['25BCS072', 'DHRUVI PRADIP PATIL'],
    ['25BCS073', 'DIDDUKURI LIKITH AKSHAY'],
    ['25BCS074', 'DIVYANSH SINGH'],
    ['25BCS075', 'DIVYANSHI BHAGWAT MADAVI'],
    ['25BCS076', 'DIVYANSHU PRAJAPATI'],
    ['25BCS077', 'DIXIT VEDANT SUJIT'],
    ['25BCS078', 'DULLA SHARAN TEJA REDDY'],
    ['25BCS079', 'EEDALA RISHI RAGHAVENDRA'],
    ['25BCS080', 'ELLA HASINI'],
    ['25BCS081', 'ESLAVATH ARAVIND'],
    ['25BCS082', 'ESWARA VENKATA MANOHAR'],
    ['25BCS083', 'GADILLI MADHURI'],
    ['25BCS084', 'GAJULA VISHNU VARDHAN'],
    ['25BCS085', 'GAMIT JAYKUMAR ASHWINBHAI'],
    ['25BCS086', 'GOKA HARSHITHA'],
    ['25BCS087', 'GOVIND GAUTAM'],
    ['25BCS088', 'GRANDHI PRANEETHA'],
    ['25BCS089', 'GRANDHI TANAY KUMAR'],
    ['25BCS090', 'GUNDA VIKAS'],
    ['25BCS091', 'HARI BHAGAT'],
    ['25BCS092', 'HARISH SWAMI'],
    ['25BCS093', 'HARSH VARDHAN SINGH'],
    ['25BCS094', 'HARSHAL VISHALBHAI KANSAGARA'],
    ['25BCS095', 'HARSHIT NIGAM'],
    ['25BCS096', 'ISHIKA SINGH'],
    ['25BCS097', 'JAIVEER SINGH'],
    ['25BCS098', 'JANGID SHREYAN MUKESH'],
    ['25BCS099', 'JEEYA AJAYKUMAR PATEL'],
    ['25BCS100', 'JENIL NATHABHAI KORAT'],
    ['25BCS101', 'JETTI JAHNAVI'],
    ['25BCS102', 'JOGINIPELLI SACHITH'],
    ['25BCS103', 'K V RAGHAV'],
    ['25BCS104', 'KADAGOTI BABITHA RAO'],
    ['25BCS105', 'KAKARLA SATYANVITH REDDY'],
    ['25BCS106', 'KALIKANT TRIPATHI'],
    ['25BCS107', 'KANCHI NIGAM'],
    ['25BCS108', 'KANIKE KEDHARNATH'],
    ['25BCS109', 'KARANAM SHRIYA'],
    ['25BCS110', 'KARNA NIHAAL REDDY'],
    ['25BCS111', 'KARNATI SAHASRA'],
    ['25BCS112', 'KATARI NUTAN KISHORE'],
    ['25BCS113', 'KEERTHANRAJ JAKANUR'],
    ['25BCS114', 'KEKAN VEDANT RAMPRASAD'],
    ['25BCS115', 'KEMISETTY SAI AJAY KUMAR'],
    ['25BCS116', 'KETAN SHARMA'],
    ['25BCS117', 'KETHEPALLY HARI SRIKAR'],
    ['25BCS118', 'KISHLAY KUMAR'],
    ['25BCS119', 'KONDA RISHIT SAI'],
    ['25BCS120', 'KONDREDDY REVANTH REDDY'],
    ['25BCS121', 'KORVI SHARAN'],
    ['25BCS122', 'KOTA MURARIDHAR REDDY'],
    ['25BCS123', 'KRISHIV KUMAR'],
    ['25BCS124', 'KRITARTH SHARMA'],
    ['25BCS125', 'KSHITIJ GOYAL'],
    ['25BCS126', 'KUNAL CHOUHAN'],
    ['25BCS127', 'LAKKIREDDY AJITH KUMAR REDDY'],
    ['25BCS128', 'LAKSHYA SHARMA'],
    ['25BCS129', 'LINGAVARAPU LOHI AISHWARYA'],
    ['25BCS130', 'MADDIREDDY VINAYAKA KARTHIKEYA REDDY'],
    ['25BCS131', 'MADHUR TARE'],
    ['25BCS132', 'MAHAK SALONIYA'],
    ['25BCS133', 'MAHESH VISHNOI'],
    ['25BCS134', 'MANDA VASANTH ANVESH'],
    ['25BCS135', 'MANDUGULA TITUS'],
    ['25BCS136', 'MANGAL SURESH SHARMA'],
    ['25BCS137', 'MANJEET KUMAR'],
    ['25BCS138', 'MANKAR SUBODH SWAGAT'],
    ['25BCS139', 'MANVI NAREDI'],
    ['25BCS140', 'MAYANK MANITHIA'],
    ['25BCS142', 'MISHTHI GUPTA'],
    ['25BCS143', 'MOHAMMED ABDUL MUQEEM'],
    ['25BCS144', 'MOHD AMASH MISBAH'],
    ['25BCS145', 'MOHIT KUMAR'],
    ['25BCS146', 'MOHIT KUMAR MEENA'],
    ['25BCS147', 'MOHIT RAJ'],
    ['25BCS148', 'MOOLI SREE LEKHA'],
    ['25BCS149', 'MORASA RAMCHARAN'],
    ['25BCS150', 'MUKESH'],
];

$blocks       = range('A', 'I');
$passwordHash = password_hash('student123', PASSWORD_DEFAULT);

$checkRoll  = $db->prepare('SELECT 1 FROM student_profiles WHERE roll_no = ?');
$insUser    = $db->prepare('INSERT INTO users (email, password_hash, full_name) VALUES (?, ?, ?)');
$insProfile = $db->prepare('INSERT INTO student_profiles (user_id, roll_no, branch, admission_year, hostel_id, room_no) VALUES (?, ?, ?, ?, ?, ?)');
$insRole    = $db->prepare('INSERT INTO user_roles (user_id, role, hostel_id) VALUES (?, "student", ?)');

$inserted = 0;
$skipped  = 0;

foreach ($roster as [$roll, $rawName]) {
    $checkRoll->execute([$roll]);
    if ($checkRoll->fetch()) {
        $skipped++;
        continue;
    }

    $fullName = mb_convert_case(mb_strtolower(trim($rawName)), MB_CASE_TITLE);
    $email    = strtolower($roll) . '@college.edu';
    $year     = 2000 + (int)substr($roll, 0, 2);
    $hostelId = random_int(1, 7);
    $roomNo   = $blocks[array_rand($blocks)] . ((random_int(0, 3) + 1) * 100 + random_int(1, 4));

    $db->beginTransaction();
    $insUser->execute([$email, $passwordHash, $fullName]);
    $userId = (int)$db->lastInsertId();
    $insProfile->execute([$userId, $roll, 'Computer Science', $year, $hostelId, $roomNo]);
    $insRole->execute([$userId, $hostelId]);
    $db->commit();
    $inserted++;
}

echo "Inserted $inserted students, skipped $skipped (roll number already existed).\n";
echo "Default password for every seeded account: student123\n";
