<?php

function fk_ref(string $from, string $id, string $label): array
{
    return ['ref_from' => $from, 'ref_id' => $id, 'ref_label' => $label];
}

$clientRef = fk_ref('clients', 'id_client', "CONCAT(last_name, ' ', first_name)");
$trainerRef = fk_ref('trainers', 'id_trainer', "CONCAT(last_name, ' ', first_name)");
$hallRef = fk_ref('halls', 'id_hall', 'name');
$typeRef = fk_ref('membership_types', 'id_type', 'name');
$classRef = fk_ref('classes', 'id_class', "CONCAT(name, ' — ', DATE_FORMAT(start_time, '%d.%m.%Y %H:%i'))");
$membershipRef = fk_ref(
    'memberships m JOIN clients c ON c.id_client = m.id_client JOIN membership_types t ON t.id_type = m.id_type',
    'm.id_membership',
    "CONCAT('№', m.id_membership, ' — ', c.last_name, ', ', t.name)"
);

return [
    'clients' => [
        'title' => 'Клієнти',
        'table' => 'clients',
        'pk' => 'id_client',
        'fields' => [
            'last_name' => ['label' => 'Прізвище', 'type' => 'text', 'required' => true, 'max' => 50],
            'first_name' => ['label' => 'Ім’я', 'type' => 'text', 'required' => true, 'max' => 50],
            'phone' => ['label' => 'Телефон', 'type' => 'text', 'required' => true, 'max' => 20,
                'pattern' => '/^\+?[0-9]{10,15}$/', 'hint' => 'Телефон: 10–15 цифр, можна з «+»'],
            'email' => ['label' => 'Email', 'type' => 'email', 'max' => 100],
            'date_of_birth' => ['label' => 'Дата народження', 'type' => 'date'],
            'registration_date' => ['label' => 'Дата реєстрації', 'type' => 'date', 'required' => true, 'default' => 'today'],
            'status' => ['label' => 'Статус', 'type' => 'select', 'required' => true,
                'options' => ['активний', 'заблокований']],
        ],
        'list' => [
            'select' => 'c.id_client AS id, c.last_name AS `Прізвище`, c.first_name AS `Ім’я`, c.phone AS `Телефон`, c.email AS `Email`, c.registration_date AS `Реєстрація`, c.status AS `Статус`',
            'from' => 'clients c',
            'order' => 'c.id_client',
            'search' => ['c.last_name', 'c.first_name', 'c.phone', 'c.email'],
        ],
        'cascade' => [['visits', 'id_client'], ['enrollments', 'id_client'], ['payments', 'id_client'], ['memberships', 'id_client']],
    ],

    'trainers' => [
        'title' => 'Тренери',
        'table' => 'trainers',
        'pk' => 'id_trainer',
        'fields' => [
            'last_name' => ['label' => 'Прізвище', 'type' => 'text', 'required' => true, 'max' => 50],
            'first_name' => ['label' => 'Ім’я', 'type' => 'text', 'required' => true, 'max' => 50],
            'phone' => ['label' => 'Телефон', 'type' => 'text', 'required' => true, 'max' => 20,
                'pattern' => '/^\+?[0-9]{10,15}$/', 'hint' => 'Телефон: 10–15 цифр, можна з «+»'],
            'specialization' => ['label' => 'Спеціалізація', 'type' => 'text', 'max' => 100],
            'hire_date' => ['label' => 'Дата прийому', 'type' => 'date', 'required' => true, 'default' => 'today'],
            'is_active' => ['label' => 'Працює', 'type' => 'bool', 'default' => '1'],
        ],
        'list' => [
            'select' => "t.id_trainer AS id, t.last_name AS `Прізвище`, t.first_name AS `Ім’я`, t.phone AS `Телефон`, t.specialization AS `Спеціалізація`, t.hire_date AS `Прийнятий`, IF(t.is_active, 'так', 'ні') AS `Працює`",
            'from' => 'trainers t',
            'order' => 't.id_trainer',
            'search' => ['t.last_name', 't.first_name', 't.phone', 't.specialization'],
        ],
    ],

    'halls' => [
        'title' => 'Зали',
        'table' => 'halls',
        'pk' => 'id_hall',
        'fields' => [
            'name' => ['label' => 'Назва', 'type' => 'text', 'required' => true, 'max' => 50],
            'capacity' => ['label' => 'Місткість', 'type' => 'int', 'required' => true, 'min' => 1, 'max_value' => 1000],
            'floor' => ['label' => 'Поверх', 'type' => 'int', 'required' => true, 'min' => 0, 'max_value' => 50, 'default' => '1'],
            'description' => ['label' => 'Опис', 'type' => 'textarea', 'max' => 1000],
        ],
        'list' => [
            'select' => 'h.id_hall AS id, h.name AS `Назва`, h.capacity AS `Місткість`, h.floor AS `Поверх`, h.description AS `Опис`',
            'from' => 'halls h',
            'order' => 'h.id_hall',
            'search' => ['h.name', 'h.description'],
        ],
    ],

    'membership_types' => [
        'title' => 'Типи абонементів',
        'table' => 'membership_types',
        'pk' => 'id_type',
        'fields' => [
            'name' => ['label' => 'Назва', 'type' => 'text', 'required' => true, 'max' => 50],
            'duration_days' => ['label' => 'Тривалість (днів)', 'type' => 'int', 'required' => true, 'min' => 1, 'max_value' => 3650],
            'price' => ['label' => 'Ціна, грн', 'type' => 'decimal', 'required' => true, 'min' => 0.01],
            'description' => ['label' => 'Опис', 'type' => 'textarea', 'max' => 1000],
            'is_active' => ['label' => 'Діє', 'type' => 'bool', 'default' => '1'],
        ],
        'list' => [
            'select' => "t.id_type AS id, t.name AS `Назва`, t.duration_days AS `Днів`, t.price AS `Ціна`, t.description AS `Опис`, IF(t.is_active, 'так', 'ні') AS `Діє`",
            'from' => 'membership_types t',
            'order' => 't.id_type',
            'search' => ['t.name', 't.description'],
        ],
    ],

    'memberships' => [
        'title' => 'Абонементи',
        'table' => 'memberships',
        'pk' => 'id_membership',
        'fields' => [
            'id_client' => ['label' => 'Клієнт', 'type' => 'fk', 'required' => true] + $clientRef,
            'id_type' => ['label' => 'Тип абонемента', 'type' => 'fk', 'required' => true] + $typeRef,
            'start_date' => ['label' => 'Початок', 'type' => 'date', 'required' => true, 'default' => 'today'],
            'end_date' => ['label' => 'Завершення', 'type' => 'date', 'required' => true],
            'status' => ['label' => 'Статус', 'type' => 'select', 'required' => true,
                'options' => ['активний', 'завершений', 'заморожений']],
        ],
        'list' => [
            'select' => "m.id_membership AS id, CONCAT(c.last_name, ' ', c.first_name) AS `Клієнт`, t.name AS `Тип`, m.start_date AS `Початок`, m.end_date AS `Кінець`, m.status AS `Статус`",
            'from' => 'memberships m JOIN clients c ON c.id_client = m.id_client JOIN membership_types t ON t.id_type = m.id_type',
            'order' => 'm.id_membership',
            'search' => ['c.last_name', 'c.first_name', 't.name', 'm.status'],
        ],
        'validate' => function (array $d): array {
            $e = [];
            if ($d['start_date'] && $d['end_date'] && $d['end_date'] < $d['start_date']) {
                $e['end_date'] = 'Дата завершення не може бути раніше за початок';
            }
            return $e;
        },
    ],

    'classes' => [
        'title' => 'Заняття',
        'table' => 'classes',
        'pk' => 'id_class',
        'fields' => [
            'id_trainer' => ['label' => 'Тренер', 'type' => 'fk', 'required' => true] + $trainerRef,
            'id_hall' => ['label' => 'Зал', 'type' => 'fk', 'required' => true] + $hallRef,
            'name' => ['label' => 'Назва заняття', 'type' => 'text', 'required' => true, 'max' => 100],
            'start_time' => ['label' => 'Початок', 'type' => 'datetime', 'required' => true, 'default' => 'now'],
            'duration_minutes' => ['label' => 'Тривалість (хв)', 'type' => 'int', 'required' => true, 'min' => 1, 'max_value' => 600, 'default' => '60'],
            'max_participants' => ['label' => 'Макс. учасників', 'type' => 'int', 'required' => true, 'min' => 1, 'max_value' => 500],
            'status' => ['label' => 'Статус', 'type' => 'select', 'required' => true,
                'options' => ['заплановано', 'проведено', 'скасовано']],
        ],
        'list' => [
            'select' => "cl.id_class AS id, cl.name AS `Назва`, CONCAT(tr.last_name, ' ', tr.first_name) AS `Тренер`, h.name AS `Зал`, cl.start_time AS `Початок`, cl.duration_minutes AS `Хв`, cl.max_participants AS `Місць`, cl.status AS `Статус`",
            'from' => 'classes cl JOIN trainers tr ON tr.id_trainer = cl.id_trainer JOIN halls h ON h.id_hall = cl.id_hall',
            'order' => 'cl.start_time DESC',
            'search' => ['cl.name', 'tr.last_name', 'tr.first_name', 'h.name'],
        ],
        'cascade' => [['visits', 'id_class'], ['enrollments', 'id_class']],
    ],

    'enrollments' => [
        'title' => 'Записи на заняття',
        'table' => 'enrollments',
        'pk' => 'id_enrollment',
        'fields' => [
            'id_client' => ['label' => 'Клієнт', 'type' => 'fk', 'required' => true] + $clientRef,
            'id_class' => ['label' => 'Заняття', 'type' => 'fk', 'required' => true] + $classRef,
            'enrollment_date' => ['label' => 'Дата запису', 'type' => 'datetime', 'required' => true, 'default' => 'now'],
            'status' => ['label' => 'Статус', 'type' => 'select', 'required' => true,
                'options' => ['записаний', 'відвідав', 'не прийшов', 'скасовано']],
        ],
        'list' => [
            'select' => "e.id_enrollment AS id, CONCAT(c.last_name, ' ', c.first_name) AS `Клієнт`, cl.name AS `Заняття`, cl.start_time AS `Дата заняття`, e.enrollment_date AS `Дата запису`, e.status AS `Статус`",
            'from' => 'enrollments e JOIN clients c ON c.id_client = e.id_client JOIN classes cl ON cl.id_class = e.id_class',
            'order' => 'e.id_enrollment DESC',
            'search' => ['c.last_name', 'c.first_name', 'cl.name', 'e.status'],
        ],
    ],

    'visits' => [
        'title' => 'Відвідування',
        'table' => 'visits',
        'pk' => 'id_visit',
        'fields' => [
            'id_client' => ['label' => 'Клієнт', 'type' => 'fk', 'required' => true] + $clientRef,
            'id_class' => ['label' => 'Заняття (лише для типу «заняття»)', 'type' => 'fk'] + $classRef,
            'visit_datetime' => ['label' => 'Час візиту', 'type' => 'datetime', 'required' => true, 'default' => 'now'],
            'entry_type' => ['label' => 'Тип входу', 'type' => 'select', 'required' => true,
                'options' => ['заняття', 'самостійний']],
        ],
        'list' => [
            'select' => "v.id_visit AS id, CONCAT(c.last_name, ' ', c.first_name) AS `Клієнт`, IFNULL(cl.name, '—') AS `Заняття`, v.visit_datetime AS `Час візиту`, v.entry_type AS `Тип входу`",
            'from' => 'visits v JOIN clients c ON c.id_client = v.id_client LEFT JOIN classes cl ON cl.id_class = v.id_class',
            'order' => 'v.visit_datetime DESC',
            'search' => ['c.last_name', 'c.first_name', 'cl.name', 'v.entry_type'],
        ],
        'validate' => function (array $d): array {
            $e = [];
            if ($d['entry_type'] === 'заняття' && empty($d['id_class'])) {
                $e['id_class'] = 'Для типу «заняття» потрібно вибрати заняття';
            }
            if ($d['entry_type'] === 'самостійний' && !empty($d['id_class'])) {
                $e['id_class'] = 'Для самостійного візиту заняття вказувати не потрібно';
            }
            return $e;
        },
    ],

    'payments' => [
        'title' => 'Платежі',
        'table' => 'payments',
        'pk' => 'id_payment',
        'fields' => [
            'id_client' => ['label' => 'Клієнт', 'type' => 'fk', 'required' => true] + $clientRef,
            'id_membership' => ['label' => 'Абонемент', 'type' => 'fk'] + $membershipRef,
            'amount' => ['label' => 'Сума, грн', 'type' => 'decimal', 'required' => true, 'min' => 0.01],
            'payment_date' => ['label' => 'Дата платежу', 'type' => 'datetime', 'required' => true, 'default' => 'now'],
            'payment_method' => ['label' => 'Спосіб оплати', 'type' => 'select', 'required' => true,
                'options' => ['готівка', 'карта', 'онлайн']],
            'status' => ['label' => 'Статус', 'type' => 'select', 'required' => true,
                'options' => ['оплачено', 'очікує', 'повернено']],
        ],
        'list' => [
            'select' => "p.id_payment AS id, CONCAT(c.last_name, ' ', c.first_name) AS `Клієнт`, IFNULL(CONCAT(mt.name, ' / ', m.start_date, ' – ', m.end_date), '—') AS `Абонемент`, p.amount AS `Сума`, p.payment_date AS `Дата`, p.payment_method AS `Спосіб`, p.status AS `Статус`",
            'from' => 'payments p JOIN clients c ON c.id_client = p.id_client LEFT JOIN memberships m ON m.id_membership = p.id_membership LEFT JOIN membership_types mt ON mt.id_type = m.id_type',
            'order' => 'p.payment_date DESC',
            'search' => ['c.last_name', 'c.first_name', 'mt.name', 'p.payment_method', 'p.status'],
        ],
        'validate' => function (array $d): array {
            $e = [];
            if (!empty($d['id_membership']) && !empty($d['id_client'])) {
                $st = db()->prepare('SELECT COUNT(*) FROM memberships WHERE id_membership = :m AND id_client = :c');
                $st->execute([':m' => $d['id_membership'], ':c' => $d['id_client']]);
                if ((int)$st->fetchColumn() === 0) {
                    $e['id_membership'] = 'Цей абонемент належить іншому клієнту';
                }
            }
            return $e;
        },
    ],
];
