<?php

namespace App\LiveData;

/**
 * Committed sample results for the "Live Data (Estonian registers)" story,
 * shown, flagged as samples, when a register cannot be used (failure,
 * timeout, rate limit). Copied from the registers' public answers in
 * December 2026 and not kept up to date: they show the result layout, not
 * current register data.
 */
final class Samples
{
    /** @return list<array{id: string, title: string, meta: list<string>, url: ?string, sample: bool}> */
    public static function for(string $category): array
    {
        $rows = $category === 'address' ? self::ADDRESSES : self::COMPANIES;

        return array_map(fn (array $row) => $row + ['url' => null, 'sample' => true], $rows);
    }

    private const ADDRESSES = [
        ['id' => 'EE01172149', 'title' => 'Narva mnt 5, Kesklinna linnaosa, Tallinn, Harju maakond', 'meta' => ['Building', 'ADS EE01172149', '10117']],
        ['id' => 'EE00664213', 'title' => 'Narva mnt 5, Jõhvi linn, Jõhvi vald, Ida-Viru maakond', 'meta' => ['Building', 'ADS EE00664213', '41531']],
        ['id' => 'ME00653515', 'title' => 'Toompea tn 1, Kesklinna linnaosa, Tallinn, Harju maakond', 'meta' => ['Building', 'ADS ME00653515', '10130']],
        ['id' => 'EE00774656', 'title' => 'Raekoja plats 1, Tartu linn, Tartu linn, Tartu maakond', 'meta' => ['Building', 'ADS EE00774656', '51003']],
    ];

    private const COMPANIES = [
        ['id' => '10234957', 'title' => 'Telia Eesti AS', 'meta' => ['Reg. code 10234957', 'Harju maakond, Tallinn, Kristiine linnaosa, Mustamäe tee 3']],
        ['id' => '10421629', 'title' => 'Eesti Energia AS', 'meta' => ['Reg. code 10421629', 'Harju maakond, Tallinn, Kesklinna linnaosa, Lelle tn 22']],
        ['id' => '80013034', 'title' => 'Telia Spordiklubi', 'meta' => ['Reg. code 80013034', 'Harju maakond, Tallinn, Kristiine linnaosa, Mustamäe tee 3']],
    ];
}
