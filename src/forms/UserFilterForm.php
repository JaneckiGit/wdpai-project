<?php

declare(strict_types=1);

namespace App\Form;

/* Filtry listy użytkowników w panelu administratora (GET /api/users): fraza (imię lub e-mail) i grupa. */
final class UserFilterForm extends Form
{
    // Grupa => klucz nazwy w katalogu tłumaczeń (Laboratorium 14).
    public const GROUPS = ['all' => 'users.group_all', 'hosts' => 'users.group_hosts', 'blocked' => 'users.group_blocked'];

    public readonly string $query;
    public readonly string $group;

    public function __construct(array $input = [])
    {
        $this->query = self::text($input, 'q');
        $this->group = self::textOr($input, 'group', 'all');
    }

    protected function validate(): void
    {
        $this->requireMaxLength('q', $this->query, 100, $this->t('validation.query_max'));
        $this->requireChoice('group', $this->group, array_keys(self::GROUPS), $this->t('validation.user_group'));
    }
}
