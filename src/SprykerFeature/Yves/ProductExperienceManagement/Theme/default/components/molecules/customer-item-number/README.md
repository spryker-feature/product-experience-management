Shows the customer item number of the company user as plain secondary text "Your item no.: {number}", in the style of the SKU text. Renders nothing without a number.

Optional data keys for a parent component that updates the number in the browser, as `customer-item-number-form` does after a save:

- `isAlwaysRendered`: render the element also without a number, hidden with the `is-hidden` class.
- `jsName`: the JS name of the parent. The root element gets `{jsName}__badge` and the value gets `{jsName}__value`.
