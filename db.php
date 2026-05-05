<?php

declare(strict_types=1);

define('DB_FILE', __DIR__ . '/university_timetable.sqlite');

function pdo_options(): array
{
    return [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
}

function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . DB_FILE, null, null, pdo_options());
    $pdo->exec('PRAGMA foreign_keys = ON');

    initialize_schema($pdo);
    ensure_default_admin($pdo);
    ensure_default_viewer($pdo);
    seed_reference_data($pdo);

    return $pdo;
}

function schema_sql(): array
{
    return [
        <<<'SQL'
CREATE TABLE IF NOT EXISTS departments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    code TEXT NOT NULL UNIQUE,
    hod_name TEXT NOT NULL,
    color_code TEXT NOT NULL DEFAULT '#1a73e8',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS teachers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    employee_id TEXT NOT NULL UNIQUE,
    department_id INTEGER NOT NULL,
    email TEXT NOT NULL UNIQUE,
    phone TEXT,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_teachers_department
        FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS rooms (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room_number TEXT NOT NULL UNIQUE,
    capacity INTEGER NOT NULL DEFAULT 0,
    type TEXT NOT NULL DEFAULT 'Theory' CHECK (type IN ('Theory', 'Lab', 'Seminar')),
    building TEXT NOT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS courses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_code TEXT NOT NULL UNIQUE,
    course_name TEXT NOT NULL,
    credit_hours TEXT NOT NULL,
    department_id INTEGER NOT NULL,
    type TEXT NOT NULL DEFAULT 'Theory' CHECK (type IN ('Theory', 'Lab', 'NonCredited')),
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_courses_department
        FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'viewer' CHECK (role IN ('admin', 'viewer', 'creator')),
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS timetable_slots (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    department_id INTEGER NOT NULL,
    course_id INTEGER NOT NULL,
    teacher_id INTEGER NOT NULL,
    room_id INTEGER NOT NULL,
    day TEXT NOT NULL CHECK (day IN ('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday')),
    display_time_start TEXT NOT NULL,
    display_time_end TEXT NOT NULL,
    actual_time_start TEXT NOT NULL,
    actual_time_end TEXT NOT NULL,
    semester INTEGER NOT NULL,
    section TEXT NOT NULL,
    slot_type TEXT NOT NULL CHECK (slot_type IN ('Theory', 'Lab')),
    academic_year TEXT NOT NULL,
    session TEXT NOT NULL CHECK (session IN ('Morning', 'Evening')),
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_slots_department
        FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_slots_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_slots_teacher
        FOREIGN KEY (teacher_id) REFERENCES teachers(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_slots_room
        FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);
SQL,
    ];
}

function initialize_schema(PDO $pdo): void
{
    $pdo->exec('PRAGMA foreign_keys = ON');
    foreach (schema_sql() as $statement) {
        $pdo->exec($statement);
    }

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_teacher_day_time ON timetable_slots (teacher_id, day, actual_time_start, actual_time_end)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_room_day_time ON timetable_slots (room_id, day, actual_time_start, actual_time_end)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_dept_sem_sec_day ON timetable_slots (department_id, semester, section, day, actual_time_start, actual_time_end)');

    $pdo->exec("INSERT OR IGNORE INTO departments (id, name, code, hod_name, color_code) VALUES
        (1, 'Information Sciences', 'IS', 'Dr. Placeholder HOD', '#1a73e8'),
        (2, 'Computer Science', 'CS', 'Dr. Placeholder HOD', '#1a73e8'),
        (3, 'Education', 'EDU', 'Dr. Placeholder HOD', '#d32f2f'),
        (4, 'Zoology', 'ZOO', 'Dr. Placeholder HOD', '#2f855a'),
        (5, 'Information Technology', 'IT', 'Dr. Placeholder HOD', '#805ad5'),
        (6, 'Mathematics', 'MATH', 'Dr. Placeholder HOD', '#c05621')");
}

function ensure_default_admin(PDO $pdo): void
{
    $stmt = $pdo->query('SELECT COUNT(*) FROM users');
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }

    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
    $stmt->execute([
        ':name' => 'Admin User',
        ':email' => 'admin@university.edu',
        ':password' => $password,
        ':role' => 'admin',
    ]);
}

function ensure_default_viewer(PDO $pdo): void
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
    $stmt->execute([':role' => 'viewer']);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }

    $password = password_hash('user123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
    $stmt->execute([
        ':name' => 'University Viewer',
        ':email' => 'viewer@university.edu',
        ':password' => $password,
        ':role' => 'viewer',
    ]);
}

function lookup_id(PDO $pdo, string $table, string $column, string $value): ?int
{
    $stmt = $pdo->prepare(sprintf('SELECT id FROM %s WHERE %s = :value LIMIT 1', $table, $column));
    $stmt->execute([':value' => $value]);
    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
}

function seed_reference_data(PDO $pdo): void
{
    $teachers = [
        ['name' => 'Dr. Shahid Naseem', 'employee_id' => 'EMP-001', 'department_id' => 2, 'email' => 'shahid.naseem@ue.edu.pk', 'phone' => '0300-1110001'],
        ['name' => 'Dr. Ayesha Khan', 'employee_id' => 'EMP-002', 'department_id' => 2, 'email' => 'ayesha.khan@ue.edu.pk', 'phone' => '0300-1110002'],
        ['name' => 'Dr. Imran Malik', 'employee_id' => 'EMP-003', 'department_id' => 2, 'email' => 'imran.malik@ue.edu.pk', 'phone' => '0300-1110003'],
        ['name' => 'Dr. Faizan Ahmed', 'employee_id' => 'EMP-004', 'department_id' => 2, 'email' => 'faizan.ahmed@ue.edu.pk', 'phone' => '0300-1110004'],
        ['name' => 'Dr. Bilal Iqbal', 'employee_id' => 'EMP-005', 'department_id' => 2, 'email' => 'bilal.iqbal@ue.edu.pk', 'phone' => '0300-1110005'],
        ['name' => 'Dr. Rida Fatima', 'employee_id' => 'EMP-006', 'department_id' => 2, 'email' => 'rida.fatima@ue.edu.pk', 'phone' => '0300-1110006'],
        ['name' => 'Mr. Hamza Ali', 'employee_id' => 'EMP-007', 'department_id' => 5, 'email' => 'hamza.ali@ue.edu.pk', 'phone' => '0300-1110007'],
        ['name' => 'Ms. Farah Noor', 'employee_id' => 'EMP-008', 'department_id' => 5, 'email' => 'farah.noor@ue.edu.pk', 'phone' => '0300-1110008'],
        ['name' => 'Mr. Saad Ahmed', 'employee_id' => 'EMP-009', 'department_id' => 5, 'email' => 'saad.ahmed@ue.edu.pk', 'phone' => '0300-1110009'],
        ['name' => 'Dr. Nadia Siddique', 'employee_id' => 'EMP-010', 'department_id' => 1, 'email' => 'nadia.siddique@ue.edu.pk', 'phone' => '0300-1110010'],
        ['name' => 'Ms. Hina Tariq', 'employee_id' => 'EMP-011', 'department_id' => 3, 'email' => 'hina.tariq@ue.edu.pk', 'phone' => '0300-1110011'],
        ['name' => 'Dr. Maria Khan', 'employee_id' => 'EMP-012', 'department_id' => 3, 'email' => 'maria.khan@ue.edu.pk', 'phone' => '0300-1110012'],
        ['name' => 'Dr. Zubair Hassan', 'employee_id' => 'EMP-013', 'department_id' => 4, 'email' => 'zubair.hassan@ue.edu.pk', 'phone' => '0300-1110013'],
        ['name' => 'Dr. Usman Qureshi', 'employee_id' => 'EMP-014', 'department_id' => 6, 'email' => 'usman.qureshi@ue.edu.pk', 'phone' => '0300-1110014'],
        ['name' => 'Dr. Sana Javed', 'employee_id' => 'EMP-015', 'department_id' => 6, 'email' => 'sana.javed@ue.edu.pk', 'phone' => '0300-1110015'],
    ];

    $rooms = [
        ['room_number' => '101', 'capacity' => 60, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '102', 'capacity' => 60, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '103', 'capacity' => 50, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '104', 'capacity' => 50, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '201', 'capacity' => 70, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '202', 'capacity' => 70, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '203', 'capacity' => 70, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '204', 'capacity' => 70, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '205', 'capacity' => 45, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => '206', 'capacity' => 45, 'type' => 'Theory', 'building' => 'Academic Block'],
        ['room_number' => 'Lab-1', 'capacity' => 30, 'type' => 'Lab', 'building' => 'Academic Block'],
        ['room_number' => 'Lab-2', 'capacity' => 30, 'type' => 'Lab', 'building' => 'Academic Block'],
        ['room_number' => 'Lab-3', 'capacity' => 30, 'type' => 'Lab', 'building' => 'Academic Block'],
        ['room_number' => 'Seminar-A', 'capacity' => 90, 'type' => 'Seminar', 'building' => 'Academic Block'],
        ['room_number' => 'Seminar-B', 'capacity' => 90, 'type' => 'Seminar', 'building' => 'Academic Block'],
    ];

    $courses = [
        ['course_code' => 'COMP3149', 'course_name' => 'Compiler Construction', 'credit_hours' => '3(2+1)', 'department_id' => 2, 'type' => 'Theory'],
        ['course_code' => 'COMP3110', 'course_name' => 'Database Systems', 'credit_hours' => '3(2+1)', 'department_id' => 2, 'type' => 'Theory'],
        ['course_code' => 'COMP3210', 'course_name' => 'Operating Systems', 'credit_hours' => '3(2+1)', 'department_id' => 2, 'type' => 'Theory'],
        ['course_code' => 'COMP3220', 'course_name' => 'Software Engineering', 'credit_hours' => '3(2+1)', 'department_id' => 2, 'type' => 'Theory'],
        ['course_code' => 'COMP3301', 'course_name' => 'Artificial Intelligence', 'credit_hours' => '3(3+0)', 'department_id' => 2, 'type' => 'Theory'],
        ['course_code' => 'COMP3401', 'course_name' => 'Data Structures', 'credit_hours' => '3(3+0)', 'department_id' => 2, 'type' => 'Theory'],
        ['course_code' => 'COMP3501', 'course_name' => 'Computer Networks', 'credit_hours' => '3(2+1)', 'department_id' => 2, 'type' => 'Theory'],
        ['course_code' => 'CSL3101', 'course_name' => 'Database Systems Lab', 'credit_hours' => '1(0+1)', 'department_id' => 2, 'type' => 'Lab'],
        ['course_code' => 'CSL3149', 'course_name' => 'Compiler Construction Lab', 'credit_hours' => '1(0+1)', 'department_id' => 2, 'type' => 'Lab'],
        ['course_code' => 'IT2101', 'course_name' => 'Web Technologies', 'credit_hours' => '3(2+1)', 'department_id' => 5, 'type' => 'Theory'],
        ['course_code' => 'IT2202', 'course_name' => 'Network Security', 'credit_hours' => '3(2+1)', 'department_id' => 5, 'type' => 'Theory'],
        ['course_code' => 'IT2303', 'course_name' => 'Mobile App Development', 'credit_hours' => '3(2+1)', 'department_id' => 5, 'type' => 'Theory'],
        ['course_code' => 'EDU1202', 'course_name' => 'Curriculum Development', 'credit_hours' => '3(3+0)', 'department_id' => 3, 'type' => 'Theory'],
        ['course_code' => 'EDU1101', 'course_name' => 'Educational Psychology', 'credit_hours' => '3(3+0)', 'department_id' => 3, 'type' => 'Theory'],
        ['course_code' => 'MATH2101', 'course_name' => 'Calculus III', 'credit_hours' => '3(3+0)', 'department_id' => 6, 'type' => 'Theory'],
        ['course_code' => 'MATH2202', 'course_name' => 'Linear Algebra', 'credit_hours' => '3(3+0)', 'department_id' => 6, 'type' => 'Theory'],
        ['course_code' => 'ZOO1101', 'course_name' => 'General Zoology', 'credit_hours' => '3(2+1)', 'department_id' => 4, 'type' => 'Theory'],
        ['course_code' => 'ZOO1202', 'course_name' => 'Ecology and Evolution', 'credit_hours' => '3(3+0)', 'department_id' => 4, 'type' => 'Theory'],
        ['course_code' => 'IS3101', 'course_name' => 'Information Retrieval', 'credit_hours' => '3(3+0)', 'department_id' => 1, 'type' => 'Theory'],
        ['course_code' => 'IS3102', 'course_name' => 'Research Methods', 'credit_hours' => '2(2+0)', 'department_id' => 1, 'type' => 'Theory'],
        ['course_code' => 'IS3203', 'course_name' => 'Digital Libraries', 'credit_hours' => '3(3+0)', 'department_id' => 1, 'type' => 'Theory'],
    ];

    $teacherStmt = $pdo->prepare('INSERT OR IGNORE INTO teachers (name, employee_id, department_id, email, phone) VALUES (:name, :employee_id, :department_id, :email, :phone)');
    foreach ($teachers as $teacher) {
        $teacherStmt->execute([
            ':name' => $teacher['name'],
            ':employee_id' => $teacher['employee_id'],
            ':department_id' => $teacher['department_id'],
            ':email' => $teacher['email'],
            ':phone' => $teacher['phone'],
        ]);
    }

    $roomStmt = $pdo->prepare('INSERT OR IGNORE INTO rooms (room_number, capacity, type, building) VALUES (:room_number, :capacity, :type, :building)');
    foreach ($rooms as $room) {
        $roomStmt->execute([
            ':room_number' => $room['room_number'],
            ':capacity' => $room['capacity'],
            ':type' => $room['type'],
            ':building' => $room['building'],
        ]);
    }

    $courseStmt = $pdo->prepare('INSERT OR IGNORE INTO courses (course_code, course_name, credit_hours, department_id, type) VALUES (:course_code, :course_name, :credit_hours, :department_id, :type)');
    foreach ($courses as $course) {
        $courseStmt->execute([
            ':course_code' => $course['course_code'],
            ':course_name' => $course['course_name'],
            ':credit_hours' => $course['credit_hours'],
            ':department_id' => $course['department_id'],
            ':type' => $course['type'],
        ]);
    }

    $slotCount = (int) $pdo->query('SELECT COUNT(*) FROM timetable_slots')->fetchColumn();
    if ($slotCount > 18) {
        return;
    }

    $slots = [
        ['department_id' => 2, 'course_code' => 'COMP3149', 'teacher_employee_id' => 'EMP-001', 'room_number' => '201', 'day' => 'Monday', 'display_time_start' => '02:00:00', 'display_time_end' => '03:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 2, 'course_code' => 'CSL3149', 'teacher_employee_id' => 'EMP-002', 'room_number' => 'Lab-1', 'day' => 'Monday', 'display_time_start' => '03:30:00', 'display_time_end' => '05:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Lab'],
        ['department_id' => 2, 'course_code' => 'COMP3110', 'teacher_employee_id' => 'EMP-003', 'room_number' => '202', 'day' => 'Tuesday', 'display_time_start' => '02:00:00', 'display_time_end' => '03:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 5, 'course_code' => 'IT2101', 'teacher_employee_id' => 'EMP-008', 'room_number' => '103', 'day' => 'Tuesday', 'display_time_start' => '05:00:00', 'display_time_end' => '06:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 2, 'course_code' => 'COMP3220', 'teacher_employee_id' => 'EMP-005', 'room_number' => '203', 'day' => 'Wednesday', 'display_time_start' => '03:30:00', 'display_time_end' => '05:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 6, 'course_code' => 'MATH2101', 'teacher_employee_id' => 'EMP-014', 'room_number' => '104', 'day' => 'Wednesday', 'display_time_start' => '05:00:00', 'display_time_end' => '06:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 2, 'course_code' => 'COMP3401', 'teacher_employee_id' => 'EMP-004', 'room_number' => '204', 'day' => 'Thursday', 'display_time_start' => '02:00:00', 'display_time_end' => '03:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 1, 'course_code' => 'IS3101', 'teacher_employee_id' => 'EMP-010', 'room_number' => 'Seminar-A', 'day' => 'Thursday', 'display_time_start' => '06:30:00', 'display_time_end' => '08:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 3, 'course_code' => 'EDU1101', 'teacher_employee_id' => 'EMP-011', 'room_number' => '205', 'day' => 'Friday', 'display_time_start' => '03:30:00', 'display_time_end' => '05:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 4, 'course_code' => 'ZOO1101', 'teacher_employee_id' => 'EMP-013', 'room_number' => '206', 'day' => 'Friday', 'display_time_start' => '05:00:00', 'display_time_end' => '06:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 1, 'course_code' => 'IS3203', 'teacher_employee_id' => 'EMP-010', 'room_number' => 'Seminar-B', 'day' => 'Monday', 'display_time_start' => '06:30:00', 'display_time_end' => '08:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 2, 'course_code' => 'COMP3210', 'teacher_employee_id' => 'EMP-006', 'room_number' => '202', 'day' => 'Tuesday', 'display_time_start' => '03:30:00', 'display_time_end' => '05:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 5, 'course_code' => 'IT2303', 'teacher_employee_id' => 'EMP-007', 'room_number' => 'Lab-2', 'day' => 'Tuesday', 'display_time_start' => '06:30:00', 'display_time_end' => '08:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Lab'],
        ['department_id' => 3, 'course_code' => 'EDU1202', 'teacher_employee_id' => 'EMP-011', 'room_number' => '205', 'day' => 'Wednesday', 'display_time_start' => '02:00:00', 'display_time_end' => '03:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 6, 'course_code' => 'MATH2202', 'teacher_employee_id' => 'EMP-015', 'room_number' => '104', 'day' => 'Wednesday', 'display_time_start' => '06:30:00', 'display_time_end' => '08:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 4, 'course_code' => 'ZOO1202', 'teacher_employee_id' => 'EMP-013', 'room_number' => '206', 'day' => 'Thursday', 'display_time_start' => '03:30:00', 'display_time_end' => '05:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 2, 'course_code' => 'COMP3301', 'teacher_employee_id' => 'EMP-001', 'room_number' => '203', 'day' => 'Friday', 'display_time_start' => '02:00:00', 'display_time_end' => '03:30:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Theory'],
        ['department_id' => 5, 'course_code' => 'IT2202', 'teacher_employee_id' => 'EMP-009', 'room_number' => 'Lab-3', 'day' => 'Friday', 'display_time_start' => '06:30:00', 'display_time_end' => '08:00:00', 'semester' => 6, 'section' => 'A', 'slot_type' => 'Lab'],
    ];

    $slotStmt = $pdo->prepare(
        'INSERT INTO timetable_slots
        (department_id, course_id, teacher_id, room_id, day, display_time_start, display_time_end, actual_time_start, actual_time_end, semester, section, slot_type, academic_year, session)
        VALUES
        (:department_id, :course_id, :teacher_id, :room_id, :day, :display_time_start, :display_time_end, :actual_time_start, :actual_time_end, :semester, :section, :slot_type, :academic_year, :session)'
    );

    foreach ($slots as $slot) {
        $courseId = lookup_id($pdo, 'courses', 'course_code', $slot['course_code']);
        $teacherId = lookup_id($pdo, 'teachers', 'employee_id', $slot['teacher_employee_id']);
        $roomId = lookup_id($pdo, 'rooms', 'room_number', $slot['room_number']);

        if (!$courseId || !$teacherId || !$roomId) {
            continue;
        }

        $slotStmt->execute([
            ':department_id' => $slot['department_id'],
            ':course_id' => $courseId,
            ':teacher_id' => $teacherId,
            ':room_id' => $roomId,
            ':day' => $slot['day'],
            ':display_time_start' => $slot['display_time_start'],
            ':display_time_end' => $slot['display_time_end'],
            ':actual_time_start' => $slot['display_time_start'],
            ':actual_time_end' => $slot['display_time_end'],
            ':semester' => $slot['semester'],
            ':section' => $slot['section'],
            ':slot_type' => $slot['slot_type'],
            ':academic_year' => '2025-2026',
            ':session' => 'Evening',
        ]);
    }
}
