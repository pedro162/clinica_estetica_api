<?php

namespace Tests\Unit\Domain;

use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

/**
 * Base dos testes de entidades de domínio que seguem o contrato
 * buildEntity(array) -> entidade -> build() -> model Eloquent.
 *
 * Cada teste concreto declara apenas os dados:
 *  - columns():  dados com os nomes das colunas do banco;
 *  - aliases():  coluna => nome alternativo aceito pelo buildEntity (ex.: camelCase);
 *  - expected(): atributos esperados no model (padrão: columns() convertido para string).
 */
abstract class EntityMappingTestCase extends TestCase
{
    /** @return class-string */
    abstract protected function entity(): string;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function columns(): array;

    protected function aliases(): array
    {
        return [];
    }

    protected function expected(): array
    {
        return array_map(fn ($value) => (string) $value, $this->columns());
    }

    /** Entidades em que todos os campos são opcionais aceitam um array vazio. */
    protected function acceptsEmptyData(): bool
    {
        return true;
    }

    public function testBuildsTheModelFromDatabaseColumns(): void
    {
        $this->assertModelAttributes($this->expected(), $this->build($this->columns()));
    }

    public function testAcceptsTheAlternativeKeys(): void
    {
        if ($this->aliases() === []) {
            $this->markTestSkipped('A entidade não possui chaves alternativas.');
        }

        $data = [];
        foreach ($this->columns() as $column => $value) {
            $data[$this->aliases()[$column] ?? $column] = $value;
        }

        $this->assertModelAttributes($this->expected(), $this->build($data));
    }

    public function testBuildsAnEmptyModelWithoutData(): void
    {
        if (!$this->acceptsEmptyData()) {
            $this->expectException(\InvalidArgumentException::class);
        }

        $model = $this->build([]);

        $this->assertInstanceOf($this->model(), $model);
        $this->assertSame([], array_diff_key($model->getAttributes(), array_flip($this->defaultsWhenEmpty())));
    }

    /** Colunas que a entidade preenche com valor padrão mesmo sem dados. */
    protected function defaultsWhenEmpty(): array
    {
        return [];
    }

    protected function build(array $data): Model
    {
        $entityClass = $this->entity();
        $model = $entityClass::buildEntity($data)->build();

        $this->assertInstanceOf($this->model(), $model);

        return $model;
    }

    protected function assertModelAttributes(array $expected, Model $model): void
    {
        $actual = array_map(fn ($value) => is_null($value) ? null : (string) $value, $model->getAttributes());

        ksort($expected);
        ksort($actual);

        $this->assertSame($expected, $actual);
    }
}
