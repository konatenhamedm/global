<?php

namespace App\Gestion\UI\Http;

use App\Gestion\Domain\Exception\DomainException;

/** Lecture typée et validée d'un corps JSON / formulaire ; toute erreur devient une réponse 422 {detail, code}. */
final class Payload
{
    /** @param array<string,mixed> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function texte(string $k, bool $requis = false): ?string
    {
        $v = $this->data[$k] ?? null;
        $v = is_scalar($v) ? trim((string) $v) : null;
        if ($v === null || $v === '') {
            return $requis ? throw new DomainException(sprintf('Le champ « %s » est obligatoire.', $k), 'validation') : null;
        }

        return $v;
    }

    public function entier(string $k, bool $requis = false, ?int $defaut = null): ?int
    {
        $v = $this->data[$k] ?? null;
        if ($v === null || $v === '') {
            return $requis ? throw new DomainException(sprintf('Le champ « %s » est obligatoire.', $k), 'validation') : $defaut;
        }
        if (!is_numeric($v)) {
            throw new DomainException(sprintf('Le champ « %s » doit être un nombre.', $k), 'validation');
        }

        return (int) round((float) $v);
    }

    public function decimal(string $k, bool $requis = false, ?float $defaut = null): ?float
    {
        $v = $this->data[$k] ?? null;
        if ($v === null || $v === '') {
            return $requis ? throw new DomainException(sprintf('Le champ « %s » est obligatoire.', $k), 'validation') : $defaut;
        }
        if (!is_numeric($v)) {
            throw new DomainException(sprintf('Le champ « %s » doit être un nombre.', $k), 'validation');
        }

        return (float) $v;
    }

    public function booleen(string $k): bool
    {
        return filter_var($this->data[$k] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    public function date(string $k, bool $requis = false): ?\DateTimeImmutable
    {
        $v = $this->texte($k, $requis);

        return $v === null ? null : self::parseDate($v, $k);
    }

    public static function parseDate(string $v, string $champ = 'date'): \DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($v, 0, 10));
        if (!$d || $d->format('Y-m-d') !== substr($v, 0, 10)) {
            throw new DomainException(sprintf('Date invalide pour « %s » (attendu AAAA-MM-JJ).', $champ), 'validation');
        }

        return $d;
    }

    /** @return list<mixed> */
    public function liste(string $k): array
    {
        $v = $this->data[$k] ?? [];
        if (!is_array($v)) {
            throw new DomainException(sprintf('Le champ « %s » doit être une liste.', $k), 'validation');
        }

        return array_values($v);
    }

    /** @return array<string,mixed> */
    public function brut(): array
    {
        return $this->data;
    }
}
