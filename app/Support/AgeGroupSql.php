<?php

namespace App\Support;

/**
 * Age buckets for the "By Age Group" charts (Analytics and dashboard).
 *
 * Every record lands in a bucket: date of birth is optional on Add Client, and dropping the
 * ones without it made the charts show only a fraction of the clients. DOBs are read as
 * YYYY-MM-DD and, for older rows, DD-MM-YYYY / DD/MM/YYYY.
 */
final class AgeGroupSql
{
    /** Bucket for records whose date of birth is missing, unreadable or in the future. */
    public const NOT_PROVIDED = 'DOB Not Provided';

    /** @return list<string> */
    public static function labels(string $over55 = '55 +'): array
    {
        return ['Under 18', '18-24', '25-34', '35-44', '45-55', $over55, self::NOT_PROVIDED];
    }

    /** The date of birth as a DATE, or NULL when it is empty or unreadable. */
    public static function dobDate(string $dobColumn = 'dob'): string
    {
        $raw = "TRIM(CAST({$dobColumn} AS CHAR))";

        return "(CASE
                WHEN {$raw} REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' AND LEFT({$raw}, 10) <> '0000-00-00'
                    THEN STR_TO_DATE(LEFT({$raw}, 10), '%Y-%m-%d')
                WHEN {$raw} REGEXP '^[0-9]{2}[-/][0-9]{2}[-/][0-9]{4}'
                    THEN STR_TO_DATE(REPLACE(LEFT({$raw}, 10), '/', '-'), '%d-%m-%Y')
            END)";
    }

    /** CASE expression naming the bucket. 45-55 = ages 45..54; 55+ = 55 and above. */
    public static function caseSql(string $dobColumn = 'dob', string $over55 = '55 +'): string
    {
        $dob = self::dobDate($dobColumn);
        $age = "TIMESTAMPDIFF(YEAR, {$dob}, CURDATE())";
        $none = self::NOT_PROVIDED;

        return "
            CASE
                WHEN {$dob} IS NULL OR {$dob} > CURDATE() THEN '{$none}'
                WHEN {$age} < 18 THEN 'Under 18'
                WHEN {$age} BETWEEN 18 AND 24 THEN '18-24'
                WHEN {$age} BETWEEN 25 AND 34 THEN '25-34'
                WHEN {$age} BETWEEN 35 AND 44 THEN '35-44'
                WHEN {$age} BETWEEN 45 AND 54 THEN '45-55'
                ELSE '{$over55}'
            END
        ";
    }

    /**
     * Rows of {age_group, count} for every bucket (zeros included), youngest first.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $records  already filtered
     */
    public static function counts($records, string $dobColumn = 'dob'): \Illuminate\Support\Collection
    {
        $labels = self::labels();
        $labelsSql = '(' . implode(' UNION ALL ', array_map(
            fn ($label, $i) => "SELECT '{$label}'" . ($i === 0 ? ' AS age_group' : ''),
            $labels,
            array_keys($labels)
        )) . ') AS age_groups';

        return \Illuminate\Support\Facades\DB::table(\Illuminate\Support\Facades\DB::raw($labelsSql))
            ->leftJoinSub(
                $records->selectRaw(self::caseSql($dobColumn) . ' AS age_group, COUNT(*) AS count')->groupBy('age_group'),
                'age_counts',
                'age_groups.age_group',
                '=',
                'age_counts.age_group'
            )
            ->select('age_groups.age_group', \Illuminate\Support\Facades\DB::raw('COALESCE(age_counts.count, 0) AS count'))
            ->orderByRaw(self::orderSql('age_groups.age_group'))
            ->get();
    }

    /** FIELD() ordering the buckets youngest first, "DOB Not Provided" last. */
    public static function orderSql(string $column, string $over55 = '55 +'): string
    {
        $quoted = array_map(fn ($l) => "'" . $l . "'", self::labels($over55));

        return "FIELD({$column}, " . implode(', ', $quoted) . ')';
    }
}
