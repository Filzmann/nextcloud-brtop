<?php

declare(strict_types=1);

namespace OCP
{
    interface IDBConnection
    {
        public function getQueryBuilder(): object;
    }
}

namespace OCP\DB\QueryBuilder
{
    interface IQueryBuilder
    {
        public const PARAM_INT = 1;
        public const PARAM_STR_ARRAY = 2;
    }
}

namespace
{
    use OCA\BrTop\Repository\MeetingRepository;
    use OCP\DB\QueryBuilder\IQueryBuilder;
    use OCP\IDBConnection;
    use function OCA\BrTop\Tests\assertSameValue;

    // Die Filter des echten Repositorys auf synthetische Sitzungen anwenden.
    // Die Sperranforderung ist beobachtbar, das Verhalten des DB-Treibers nicht.
    final class MeetingQuery
    {
        public bool $locked = false;
        private array $columns;
        private array $conditions = [];
        private ?int $limit = null;
        private ?Closure $sort = null;

        public function __construct(private array $rows)
        {
        }

        public function select(string ...$columns): self
        {
            $this->columns = $columns;
            return $this;
        }

        public function from(string $table): self
        {
            assertSameValue('brtop_meetings', $table, 'Nur eigene Sitzungen abfragen.');
            return $this;
        }

        public function expr(): self
        {
            return $this;
        }

        public function createNamedParameter(mixed $value, ?int $type = null): mixed
        {
            if (is_array($value))
            {
                assertSameValue(IQueryBuilder::PARAM_STR_ARRAY, $type, 'Statusliste typisieren.');
            }
            return $value;
        }

        public function eq(string $column, mixed $value): Closure
        {
            return static fn(array $row): bool => $row[$column] === $value;
        }

        public function in(string $column, array $values): Closure
        {
            return static fn(array $row): bool => in_array($row[$column], $values, true);
        }

        public function lt(string $column, string $value): Closure
        {
            return static fn(array $row): bool => $row[$column] < $value;
        }

        public function where(Closure $condition): self
        {
            $this->conditions = [$condition];
            return $this;
        }

        public function andWhere(Closure $condition): self
        {
            $this->conditions[] = $condition;
            return $this;
        }

        public function orderBy(string $column, string $direction): self
        {
            $this->sort = static fn(array $a, array $b): int =>
                ($a[$column] <=> $b[$column]) * ($direction === 'DESC' ? -1 : 1);
            return $this;
        }

        public function setMaxResults(int $limit): self
        {
            $this->limit = $limit;
            return $this;
        }

        public function forUpdate(): self
        {
            $this->locked = true;
            return $this;
        }

        public function executeQuery(): self
        {
            foreach ($this->conditions as $condition)
            {
                $this->rows = array_filter($this->rows, $condition);
            }
            if ($this->sort !== null)
            {
                usort($this->rows, $this->sort);
            }
            $this->rows = array_slice($this->rows, 0, $this->limit);
            return $this;
        }

        public function fetch(): array|false
        {
            return $this->rows === [] ? false : array_intersect_key($this->rows[0], array_flip($this->columns));
        }

        public function fetchOne(): string|false
        {
            return $this->rows[0][$this->columns[0]] ?? false;
        }
    }

    $db = new class implements IDBConnection
    {
        public array $rows = [];
        public MeetingQuery $last;

        public function getQueryBuilder(): MeetingQuery
        {
            return $this->last = new MeetingQuery($this->rows);
        }
    };
    $regular = [
        'meeting_type' => 'regular_br',
        'meeting_date' => '2026-12-08',
        'invitation_status' => 'created',
        'status' => 'draft',
    ];
    $db->rows = [
        ['id' => 1, 'meeting_date' => '2026-11-24'] + $regular,
        ['id' => 2, 'meeting_date' => '2026-12-01', 'status' => 'planned'] + $regular,
        ['id' => 3, 'meeting_date' => '2026-12-02', 'status' => 'cancelled'] + $regular,
        ['id' => 4, 'meeting_date' => '2026-12-03', 'invitation_status' => 'planned'] + $regular,
        ['id' => 5, 'meeting_date' => '2026-12-04', 'meeting_type' => 'committee'] + $regular,
        ['id' => 6] + $regular,
        ['id' => 7] + $regular,
    ];
    for ($i = 8; $i < 70; $i++)
    {
        $db->rows[] = ['id' => $i, 'meeting_date' => '2026-12-15'] + $regular;
    }
    $repo = new MeetingRepository($db);
    assertSameValue($regular, $repo->lockForProtocol(6), 'Nur die gewählte Sitzung laden.');
    assertSameValue(true, $db->last->locked, 'Gleichzeitige Vorbereitungen müssen dieselbe Sitzung sperren.');
    assertSameValue(null, $repo->lockForProtocol(999), 'Fehlende Sitzung bleibt unbekannt.');
    assertSameValue('2026-12-01', $repo->previousInvitedRegularDate('2026-12-08'), 'Letzte geladene reguläre Sitzung vor dem Stichtag.');
    assertSameValue(null, $repo->previousInvitedRegularDate('2026-11-24'), 'Erster Termin ohne Rückgriff auf die Vollhistorie.');
    echo "MeetingProtocolRepositoryTest: OK\n";
}
