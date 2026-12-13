## MODIFIED Requirements

### Requirement: X-GQL-02 results kept in the object's data
X-GQL-02 SHALL NOT count a query of a called method that runs in the body of an `if` on a key of the object's own data (`_getData()`, `getData()` or `hasData()` with a literal key, directly or through a variable) when that body sets the same key (`setData('key', ...)` or `setKey(...)`). This SHALL hold also when the call is made on an item inside a loop, and SHALL NOT hold for a new object (`new` or a `create()` result), whose data is still empty.

#### Scenario: Product kept in the item's data
- **WHEN** the resolver calls `$item->getProduct()`, and `getProduct()` loads the product only when `$this->_getData('product')` is null and then calls `$this->setProduct($product)`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Product kept in the data of each item in a loop
- **WHEN** the resolver calls `$item->getProduct()` for each `$item` in a loop, and `getProduct()` keeps the product in the item's data as above
- **THEN** X-GQL-02 reports nothing

#### Scenario: Data-kept getter on a new object
- **WHEN** the resolver calls `getProduct()` as above on `new Item(...)`
- **THEN** X-GQL-02 reports the call

#### Scenario: Another key set
- **WHEN** the called method tests `getData('other')` but sets `setData('different', ...)`
- **THEN** X-GQL-02 reports the call

## ADDED Requirements

### Requirement: X-GQL-02 value filled by the parent
X-GQL-02 SHALL NOT report a query, or a call into another class, in `resolve()` after a statement that returns the value array's entry for the field (`$value[$field->getName()]`, with the names of the method's first and fourth parameters) when `isset()` or `array_key_exists()` finds it set.

#### Scenario: Children filled by the parent
- **WHEN** `resolve()` starts with `if (isset($value[$field->getName()])) { return $value[$field->getName()]; }` and runs a query and a reader call after it
- **THEN** X-GQL-02 reports nothing

#### Scenario: Query before the check
- **WHEN** the query runs before that `if`
- **THEN** X-GQL-02 reports it

#### Scenario: Another entry returned
- **WHEN** the `if` tests `$value['other']`, tests another value besides the entry, or returns something else than the entry it tests
- **THEN** X-GQL-02 reports the queries after it
