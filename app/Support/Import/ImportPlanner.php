<?php

namespace App\Support\Import;

use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Models\Item;
use App\Models\Vendor;
use App\Support\ItemRules;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Works out what an import file does to the inventory, row by row, without writing anything.
 *
 * Columns match the workbook's headers with case and spacing ignored. A row matches the active item with its host and
 * port, else, with no host, the active item with its System or endpoint. Blank cells and cells that cannot be read
 * change nothing, and every value is kept as text, never evaluated.
 */
final class ImportPlanner
{
    /** Headers the tracker knows and never imports, normalized. */
    private const array IGNORED = ['daystoexpiry', 'published', 'stakeholders'];

    private const array INTEGERS = ['port', 'cert_key_bits', 'secrecy_years'];

    private const array DATES = ['cert_expires_on', 'last_scan_on', 'target_date'];

    /** @var Collection<int, Item> */
    private Collection $items;

    /** @var array<string, int> */
    private array $vendors = [];

    /**
     * @return array<string, string> normalized header to field
     */
    public static function headers(): array
    {
        $headers = [];

        foreach (Item::FIELDS as $field => $label) {
            $headers[self::normalize($label)] = $field;
        }

        return $headers;
    }

    public static function normalize(string $header): string
    {
        return (string) preg_replace('/\s+/u', '', mb_strtolower($header));
    }

    /**
     * Drops the single quote an export puts before a cell starting with =, +, -, @, a tab or a carriage
     * return, so the cell reads back as stored.
     */
    private static function unguarded(string $cell): string
    {
        return (string) preg_replace("/^'(?=[=+\\-@\t\r])/", '', $cell);
    }

    public function plan(string $text): ImportPreview
    {
        $csv = ImportCsv::read($text);
        [$columns, $unknown, $ignored] = $this->columns($csv['header']);

        $this->items = Item::query()->with('vendor')->get();
        $this->vendors = Vendor::query()->whereNull('retired_at')->pluck('id', 'name')
            ->mapWithKeys(fn (int $id, string $name): array => [mb_strtolower(trim($name)) => $id])->all();

        $seen = [];
        $touched = [];
        $newVendors = [];
        $rows = [];

        foreach ($csv['rows'] as $number => $cells) {
            $raw = [];

            foreach ($columns as $index => $field) {
                if (($cells[$index] ?? '') !== '') {
                    $raw[$field] = self::unguarded($cells[$index]);
                }
            }

            $rows[] = $this->spelled($this->row($number, $raw, $seen, $touched), $newVendors);
        }

        $newVendors = array_values($newVendors);

        return new ImportPreview($rows, $unknown, $ignored, sha1((string) json_encode([array_map(
            fn (ImportRow $row): array => [$row->row, $row->outcome->value, $row->itemId, $row->retiredMatch, $row->changes, $row->newVendor],
            $rows,
        ), $newVendors])), $newVendors);
    }

    /**
     * Gives a row's new vendor the spelling the file first used for it, so each new vendor is created once.
     *
     * @param  array<string, string>  $newVendors  each new vendor's name as first typed, by its name in lowercase
     */
    private function spelled(ImportRow $row, array &$newVendors): ImportRow
    {
        if ($row->newVendor === null || $row->outcome === ImportOutcome::Skip) {
            return $row;
        }

        $name = $newVendors[mb_strtolower($row->newVendor)] ??= $row->newVendor;

        if ($name === $row->newVendor) {
            return $row;
        }

        $changes = $row->changes;
        $changes['vendor'][1] = $name;

        return new ImportRow($row->row, $row->outcome, $row->label, $row->reason, $row->retiredMatch, $changes, $row->flags,
            $row->itemId, $row->values, $name);
    }

    /**
     * @param  list<string>  $header
     * @return array{0: array<int, string>, 1: list<string>, 2: list<string>}
     */
    private function columns(array $header): array
    {
        $known = self::headers();
        $columns = [];
        $unknown = [];
        $ignored = [];

        foreach ($header as $index => $text) {
            $key = self::normalize($text);

            if ($key === '') {
                continue;
            }

            match (true) {
                isset($known[$key]) && ! in_array($known[$key], $columns, true) => $columns[$index] = $known[$key],
                in_array($key, self::IGNORED, true) => $ignored[] = $text,
                default => $unknown[] = $text,
            };
        }

        return [$columns, $unknown, $ignored];
    }

    /**
     * @param  array<string, string>  $raw  the filled cells by field
     * @param  array<string, int>  $seen  the row each match key first appeared on
     * @param  array<int, int>  $touched  the row each item was first matched on
     */
    private function row(int $number, array $raw, array &$seen, array &$touched): ImportRow
    {
        $system = $raw['system_name'] ?? null;
        $skip = fn (string $reason, string $label = ''): ImportRow => new ImportRow($number, ImportOutcome::Skip, $label ?: ($system ?? $raw['host'] ?? ''), $reason);

        if ($system !== null && str_starts_with($system, 'EXAMPLE')) {
            return $skip('An example row from the workbook.');
        }

        if (isset($raw['port']) && ! ctype_digit($raw['port'])) {
            return $skip("Port \"{$raw['port']}\" is not a whole number.");
        }

        $vendor = $raw['vendor_id'] ?? null;
        unset($raw['vendor_id']);

        if ($vendor !== null && mb_strlen($vendor) > 255) {
            return $skip('A vendor name is at most 255 characters.');
        }

        [$values, $flags] = self::values($raw);
        $host = $values['host'] ?? null;

        if ($host !== null) {
            $values['port'] ??= 443;
            $key = "{$host}:{$values['port']}";
            $matches = $this->items->filter(fn (Item $item): bool => $item->host === $host && $item->port === $values['port']);
        } elseif ($system !== null) {
            $key = $system;
            $matches = $this->items->filter(fn (Item $item): bool => $item->system_name !== null
                && mb_strtolower($item->system_name) === mb_strtolower($system));
        } else {
            return $skip('Enter a system or a host.');
        }

        $seenKey = mb_strtolower($key);

        if (isset($seen[$seenKey])) {
            return $skip("{$key} is already on row {$seen[$seenKey]}.", $system ?? $key);
        }

        $seen[$seenKey] = $number;
        $active = $matches->whereNull('retired_at');

        if ($active->count() > 1) {
            return $skip("{$active->count()} items are named {$system}.");
        }

        $item = $active->first();

        [$values, $newVendor] = $this->vendor($values, $vendor, $item);

        if ($item === null) {
            return $this->new($number, $values, $flags, $system ?? $key, $matches->isNotEmpty(), $newVendor);
        }

        if (isset($touched[$item->id])) {
            return $skip("{$item->label()} is already on row {$touched[$item->id]}.", $item->label());
        }

        $touched[$item->id] = $number;

        // A name match keeps the item's own spelling of its name.
        if ($host === null) {
            unset($values['system_name']);
        }

        return $this->update($number, $item, $values, $flags, $newVendor);
    }

    /**
     * Places the row's vendor: the item's own vendor when the name is its own, retired or not, else the active vendor
     * with that name, else a vendor the import creates with the name as typed. Names match with case ignored.
     *
     * @param  array<string, mixed>  $values
     * @return array{0: array<string, mixed>, 1: string|null} the values with the vendor's id, and the name of the vendor
     *                                                        to create
     */
    private function vendor(array $values, ?string $name, ?Item $item): array
    {
        if ($name === null) {
            return [$values, null];
        }

        $key = mb_strtolower($name);

        if ($item?->vendor !== null && mb_strtolower(trim($item->vendor->name)) === $key) {
            return [[...$values, 'vendor_id' => $item->vendor_id], null];
        }

        if (isset($this->vendors[$key])) {
            return [[...$values, 'vendor_id' => $this->vendors[$key]], null];
        }

        return [$values, $name];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $flags
     */
    private function new(int $number, array $values, array $flags, string $label, bool $retiredMatch, ?string $newVendor): ImportRow
    {
        try {
            $valid = ItemRules::validate($values);
        } catch (ValidationException $e) {
            return new ImportRow($number, ImportOutcome::Skip, $label, $this->firstError($e), flags: $flags);
        }

        $changes = [];

        foreach ($values as $field => $value) {
            $changes[$this->auditKey($field)] = [null, $this->auditValue($field, $value)];
        }

        if ($newVendor !== null) {
            $changes['vendor'] = [null, $newVendor];
        }

        return new ImportRow($number, ImportOutcome::New, $label, null, $retiredMatch, $this->ordered($changes), $flags, null, $valid, $newVendor);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $flags
     */
    private function update(int $number, Item $item, array $values, array $flags, ?string $newVendor): ImportRow
    {
        $current = $this->current($item);
        $changed = array_filter($values, fn (mixed $value, string $field): bool => $value !== $current[$field], ARRAY_FILTER_USE_BOTH);

        if ($changed === [] && $newVendor === null) {
            return new ImportRow($number, ImportOutcome::Skip, $item->label(), 'Nothing to change.', flags: $flags, itemId: $item->id);
        }

        try {
            $valid = ItemRules::validate([...$current, ...$changed], $item);
        } catch (ValidationException $e) {
            return new ImportRow($number, ImportOutcome::Skip, $item->label(), $this->firstError($e), flags: $flags, itemId: $item->id);
        }

        $changes = [];

        foreach (array_keys($changed) as $field) {
            $changes[$this->auditKey($field)] = [$this->auditValue($field, $current[$field]), $this->auditValue($field, $valid[$field])];
        }

        if ($newVendor !== null) {
            $changes['vendor'] = [$this->auditValue('vendor_id', $current['vendor_id']), $newVendor];
        }

        return new ImportRow($number, ImportOutcome::Update, $item->label(), null, false, $this->ordered($changes), $flags, $item->id,
            array_intersect_key($valid, $changed), $newVendor);
    }

    /**
     * The filled cells read into model values, with the cells that cannot be read flagged and left out.
     *
     * @param  array<string, string>  $raw
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    public static function values(array $raw): array
    {
        $values = [];
        $flags = [];

        foreach ($raw as $field => $text) {
            $value = match (true) {
                $field === 'host' => mb_strtolower($text),
                in_array($field, self::INTEGERS, true) => ctype_digit($text) ? (int) $text : null,
                in_array($field, self::DATES, true) => self::date($text),
                $field === 'vendor_run' => match (mb_strtolower($text)) {
                    'y', 'yes' => true,
                    'n', 'no' => false,
                    default => null,
                },
                $field === 'priority' => self::enum(Priority::class, $text),
                $field === 'remediation_status' => self::enum(RemediationStatus::class, $text),
                default => $text,
            };

            if ($value !== null) {
                $values[$field] = $value;

                continue;
            }

            $label = Item::FIELDS[$field];
            $flags[] = match (true) {
                in_array($field, self::DATES, true) => "{$label}: \"{$text}\" is not a date as YYYY-MM-DD or M/D/YYYY, so it is left unchanged.",
                $field === 'vendor_run' => "{$label}: \"{$text}\" is not Y or N, so it is left unchanged.",
                $field === 'priority' => "{$label}: \"{$text}\" is not a priority, so it is left unchanged.",
                $field === 'remediation_status' => "{$label}: \"{$text}\" is not a remediation status, so it is left unchanged.",
                default => "{$label}: \"{$text}\" is not a whole number, so it is left unchanged.",
            };
        }

        return [$values, $flags];
    }

    private static function date(string $text): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m) === 1) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $text, $m) === 1) {
            [$month, $day, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    /**
     * Reads an enum by its value or its label, with case ignored.
     *
     * @param  class-string<Priority|RemediationStatus>  $enum
     */
    private static function enum(string $enum, string $text): ?string
    {
        foreach ($enum::cases() as $case) {
            if (in_array(mb_strtolower($text), [$case->value, mb_strtolower($case->label())], true)) {
                return $case->value;
            }
        }

        return null;
    }

    /**
     * The item's fields as the import compares them: enums by value, dates as YYYY-MM-DD.
     *
     * @return array<string, mixed>
     */
    private function current(Item $item): array
    {
        $values = [];

        foreach (array_keys(Item::FIELDS) as $field) {
            $value = $item->getAttribute($field);
            $values[$field] = match (true) {
                $value instanceof BackedEnum => $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                default => $value,
            };
        }

        return $values;
    }

    private function auditKey(string $field): string
    {
        return $field === 'vendor_id' ? 'vendor' : $field;
    }

    private function auditValue(string $field, mixed $value): mixed
    {
        if ($field === 'vendor_id' && $value !== null) {
            return Vendor::query()->whereKey($value)->value('name');
        }

        return $value;
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>  $changes
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function ordered(array $changes): array
    {
        $order = array_map(fn (string $field): string => $this->auditKey($field), array_keys(Item::FIELDS));

        return array_replace(array_intersect_key(array_fill_keys($order, null), $changes), $changes);
    }

    private function firstError(ValidationException $e): string
    {
        return (string) collect($e->errors())->flatten()->first();
    }
}
