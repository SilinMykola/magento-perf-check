# Proposal

## Why

The calibration of the followed calls (change `2026-12-13-x-gql-02-follow-resolver-calls`) left findings that the code shows to be false:

- `Magento\WishlistGraphQl\Model\Resolver\WishlistItemsResolver` calls `$wishlistItem->getProduct()` in a loop over the wish list items. `Wishlist\Model\Item::getProduct()` loads the product only when it is missing from the item's data, and the item collection sets it for all items. The data-kept exemption is skipped for a call in a loop over items, because a value kept in a property of each new item does not help; a value in the item's data, set by the collection, does.
- `Magento\CatalogGraphQl\Model\Resolver\CategoryTree` resolves both the root `category` query and `CategoryTree.children`. It starts with `if (isset($value[$field->getName()])) { return $value[$field->getName()]; }`: for `children` the parent already filled the value, so the queries after it run only for the root field.

## What Changes

- The data-kept exemption of X-GQL-02 also holds for a call on an item in a loop.
- X-GQL-02 does not count a query, or a call into another class, that follows a statement of `resolve()` returning `$value[$field->getName()]` when it is set: the parent already filled the field. This applies to queries written in the resolver too, so the direct finding in `CategoryTree` goes as well.
- The rule page names the false positives that stay: a bundle's options kept in the product's data under a key held in a property, address rates loaded when the cart totals were collected, and a query that runs only when the arguments select one variant.
- X-GQL-02 stays experimental.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `graphql-rules`: X-GQL-02 keeps the data-kept exemption in a loop over items and leaves out what follows a return of the value the parent filled.

## Impact

`MemoizingMethodCollector` consumers (`ResolverCallQueryRule`), `ResolverQueryRule::listField()` through a new node visitor, fixtures and tests, `docs/rules/X-GQL-02.md`, `CHANGELOG.md`. P-LOOP-12 is not changed.
