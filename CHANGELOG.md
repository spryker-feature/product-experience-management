# Changelog

## 6.0.0

### Added

- `SimpleProductCsvImportSchemaPlugin`: job type `simple-product-csv-import` for the DataExchange engine. One row per product with `Abstract SKU`, `Concrete SKU` and both statuses (`Approval Status` for the abstract, `Product Status` for the concrete).
- `SimpleProductCsvValidationStep`, the first step of the simple type: a simple product is an abstract product with exactly one concrete product, so a row whose abstract product already has another concrete product, whose concrete product belongs to another abstract product, or that repeats the abstract product of an earlier row of the batch with another concrete product is rejected and removed from the step request, so the product steps never see it.
- Export of the simple type lists only abstract products with exactly one concrete.

### Changed

- `ProductCsvImportSchemaPlugin`: the product CSV has a separate `Approval Status` column (`approval_status`) after `Concrete SKU`. An abstract product row carries its approval status (`draft`, `waiting_for_approval`, `approved`, `denied`) in `Approval Status`; `Product Status` is the concrete product status (`active`, `inactive`) only. Before, an abstract row carried its approval status in `Product Status`. The export writes the approval status of an abstract product into `Approval Status`. Import files of the `products-csv-import` type need the new column; the import maps the file headers through the plugin schema, so existing jobs import the new format as they are. The template and the export of a job use the column list saved with the job, so a job created before this version lacks `Approval Status` there until it is re-created.
- The `ProductCsvImport*Step` classes implement `ImportStepInterface::executeBatch(ImportStepRequestTransfer)` of `spryker/data-exchange-extension` `^0.3.0` and read the rows, the file column names and the import type from the request. For the `simple-product-csv-import` type every row is processed as the abstract and the concrete product; for `products-csv-import` the steps behave as before. The step constructors are unchanged.
- `ProductCsvImportPriceStep`, `ProductCsvImportPriceStoreStep` and `ProductCsvImportImageStep` are replaced by one step per product level: `ProductCsvImportAbstractPriceStep` / `ProductCsvImportConcretePriceStep`, `ProductCsvImportAbstractPriceStoreStep` / `ProductCsvImportConcretePriceStoreStep`, `ProductCsvImportAbstractImageStep` / `ProductCsvImportConcreteImageStep` (shared parsing and persistence in `AbstractProductCsvImportPriceStep`, `AbstractProductCsvImportPriceStoreStep`, `AbstractProductCsvImportImageStep`). The product CSV import now runs 18 steps; the factory methods `createProductCsvImportPriceStep()`, `createProductCsvImportPriceStoreStep()` and `createProductCsvImportImageStep()` are replaced accordingly.
- The job type keys are the Shared `ProductExperienceManagementConfig::IMPORT_TYPE_PRODUCT_CSV` and `IMPORT_TYPE_SIMPLE_PRODUCT_CSV` constants; the schema plugins read their `TYPE` from them.

### Fixed

- Locale lookup of localized columns is case-insensitive, so the product steps work on PostgreSQL.
- `ProductCsvImportPriceStoreStep` cached the price product by SKU only, so a concrete sharing the SKU of its abstract got no store price.

## 5.1.0

### Changed

- `AbstractProductCsvImportStep` implements `Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface` with a no-op `resetCache()`; the 15 product import steps override it and clear their static lookup caches (`sku => id`, locale, store, currency, tax set, price type, stock, shipment type, merchant, category and entity caches) there. The engine calls it after every batch, so the step caches stay bounded per batch and an entity cached as missing in one batch is found again once a later batch created it.
- Requires `spryker/data-exchange-extension` `^0.2.0`.

## 5.0.0

### Changed

- The CSV import/export engine (import jobs, job runs, run errors, the Back Office Import/Export/Template pages, the `import:job:run` console command, the `spy_import_job*` tables and the `ImportJob*` transfers) moved to the new `spryker/data-exchange` module; the plugin contracts moved to `spryker/data-exchange-extension`. This module now ships the product plugin only: `ProductCsvImportSchemaPlugin` (job type `products-csv-import`), the import and export steps and `ProductCsvExportPlaceholderProvider`.
- `ProductCsvImportSchemaPlugin` implements `Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface` and `ExportSchemaPluginInterface`, and exposes `getPlaceholderProvider()`.
- The product import steps implement `Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface` through the module's own `AbstractProductCsvImportStep`; the module depends on `spryker/data-exchange-extension` only.
- Back Office URLs moved from `/product-experience-management/{job,run,export,template}` to `/data-exchange/...`; the file systems are now `data-exchange-imports` and `data-exchange-exports`.

### Removed

- Facade methods `getImportJobCollection()`, `createImportJobCollection()`, `createImportJobRunCollection()`, `getImportJobRunCollection()`, `getImportJobRunErrorCollection()`, `exportData()`, `processNextPendingRun()` (now on `DataExchangeFacadeInterface`).
- `Business\Dependency\Plugin\*` interfaces, `Business\Export\PlaceholderProvider\ExportPlaceholderProviderInterface`, the engine config getters (`getImportStatus*()`, `getImportFileSystemName()`, `getExportFileSystemName()`, `getImportCsvBatchSize()`, `getExportCsvBatchSize()`, `getImportMaxFileSizeString()`, `getAllowedMimeTypesWithExtensions()`, `getImportErrorDisplayThreshold()`, `getImportDefaultContentType()`), the dependency provider constants `SERVICE_FILE_SYSTEM`, `FACADE_EVENT`, `SERVICE_UTIL_DATE_TIME`, `PLUGINS_IMPORT_SCHEMA`, `PLUGINS_IMPORT_PRE_PROCESSOR`, `PLUGINS_IMPORT_POST_PROCESSOR`, the `ImportJob*` transfers, the `spy_import_job` schema and the `ImportJobHelper` test helper.
- Dependencies `spryker/event`, `spryker/file-system`, `spryker/log`, `spryker/util-date-time`, `spryker/util-text`.

## 4.0.0

### Added

- Backend API resource `/products` (Get, GetCollection, Post, Patch) for concrete product CRUD, covering attributes, localized attributes, prices, image sets, stocks, product bundles, product classes and shipment types.
- Automatic parent abstract product creation on POST when `abstractSku` is omitted.
- Abstract-level `stores`, `taxSet`, `categories`, `newFrom` and `newTo` on the `/products` resource, readable and writable through the concrete endpoint.
- `ProductExperienceManagementConfig::getAbstractSkuPattern()` to customize the generated abstract product SKU format.
- Propel schemas activating the optional UUID references the API relies on: `uuid` columns and behaviors on `spy_category`, `spy_price_product_store`, `spy_product_image_set` and `spy_tax_set`, plus the `uuid` behavior on `spy_stock`.
- `spryker/api-platform` as an optional dependency (`require-dev` + `suggest`) — install it to enable the products backend API resources.

## 0.1.0

### Added

- Initial release of the ProductExperienceManagement module.
- Product attribute visibility management (PDP, PLP, Cart, None).
- Backoffice attribute list with visibility column and filter.
- Storage publisher and synchronization plugins.
- Storefront widgets: ProductAttributeVisibilityPdpWidget, ProductAttributeVisibilityPlpWidget, ProductAttributeVisibilityCartWidget.
- Client layer for reading attribute visibility from Redis.
- Data import support for attribute visibility.
