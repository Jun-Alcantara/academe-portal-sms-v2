<?php

namespace App\Enums;

/**
 * Who the admission form is for. Returning students do not apply through it;
 * they come back through their guardian's own request.
 */
enum StudentCategory: string
{
    case NewStudent = 'new';
    case Transferee = 'transferee';

    /**
     * How the category reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::NewStudent => 'New student',
            self::Transferee => 'Transferee',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $category) => ['value' => $category->value, 'label' => $category->label()],
            self::cases(),
        );
    }
}
