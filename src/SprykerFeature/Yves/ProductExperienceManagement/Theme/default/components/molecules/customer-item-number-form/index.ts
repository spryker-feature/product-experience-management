import './style.scss';
import register from 'ShopUi/app/registry';

export default register(
    'customer-item-number-form',
    () =>
        import(
            /* webpackMode: "lazy" */
            /* webpackChunkName: "customer-item-number-form" */
            './customer-item-number-form'
        ),
);
