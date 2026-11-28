<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Como Rule::unique, pero sin distinguir mayúsculas ("Petorca" = "petorca"). En MySQL lo hacía la collation; en
 * Postgres la comparación es exacta. Por defecto ignora los registros en la papelera (deleted_at).
 */
class UniqueIgnoringCase implements ValidationRule
{
    private ?int $ignoreId = null;

    /** @var array<string, mixed> */
    private array $wheres = [];

    public function __construct(
        private string $table,
        private string $column = 'name',
        private bool $withoutTrashed = true,
    ) {}

    public function ignore(?int $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function where(string $column, mixed $value): static
    {
        $this->wheres[$column] = $value;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = DB::table($this->table)
            ->whereRaw('lower('.DB::getQueryGrammar()->wrap($this->column).') = ?', [mb_strtolower($value)])
            ->when($this->withoutTrashed, fn ($q) => $q->whereNull('deleted_at'))
            ->when($this->ignoreId, fn ($q) => $q->where('id', '!=', $this->ignoreId))
            ->where($this->wheres)
            ->exists();

        if ($exists) {
            $fail('validation.unique')->translate();
        }
    }
}
