# Gwyllium Structures

Small, framework-independent data structures for PHP 8.2 and later.

## Installation

```bash
composer require gwyllium/structures
```

## Typed immutable collection

Create a concrete collection by fixing its item type:

```php
<?php

use Gwyllium\Structures\Collection;

/**
 * @extends Collection<User>
 * @psalm-immutable
 */
final class UserCollection extends Collection
{
    /**
     * @return class-string<User>
     * @psalm-pure
     */
    protected static function itemType(): string
    {
        return User::class;
    }
}
```

`itemType()` is used for runtime validation, so the collection remains type-safe even when a consuming project does not run Psalm. Classes, interfaces, subclasses, and interface implementations are supported through `instanceof` semantics.

```php
$users = new UserCollection([$firstUser, $secondUser]);

$activeUsers = $users->filter(
    fn (User $user): bool => $user->isActive(),
);

$usersWithAnother = $users->with($anotherUser);
```

The original collection is never changed. An operation may return the current instance when its contents and order would remain identical.

## API

Reading and traversal:

- `count()`, `isEmpty()`, and `isNotEmpty()`;
- `first()`, `firstOrFail()`, `last()`, and `lastOrFail()`;
- `get()` and `toArray()`;
- `foreach` through `IteratorAggregate`.

Queries and transformations:

- `contains()`;
- `any()` and `every()`;
- `filter()` and `partition()`;
- `with()` and `withMany()`;
- `without()` and `withoutMany()`.

Predicates have the Psalm contract `pure-callable(T): bool`. Methods called by a predicate must therefore be valid in a pure context.

## Semantics

Collections are shallow immutable:

- their contents and order cannot be changed after construction;
- returned arrays cannot mutate internal storage;
- stored objects are not cloned and may themselves be mutable.

Object equality is always identity equality (`===`). Distinct objects with equal property values are different items. Duplicate references are allowed. `without()` and `withoutMany()` remove every occurrence of the specified object identities.

Public array parameters have the static contract `list<T>`. At runtime, arrays with arbitrary keys are accepted and normalized with `array_values()` after every item has been validated.

An object of the wrong type causes `Gwyllium\Structures\Shared\Exception\InvalidItem`. A scalar, array, resource, or other non-object item causes PHP's standard `TypeError`.

## Development

Run all validation:

```bash
composer check
```

This validates Composer metadata, runs Psalm at error level 1, and executes the PHPUnit suite.

## License

MIT
