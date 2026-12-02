# ERD Sistem Informasi Manajemen Penggilingan Padi

Semua kuantitas persediaan disimpan dalam kg. `product_units.kg_per_unit`
menyimpan faktor konversi untuk satuan jual/beli, misalnya karung 25 kg.

```mermaid
erDiagram
    ROLES o|--o{ USERS : assigns
    USERS o|--o{ PURCHASES : records
    USERS o|--o{ SALES : records
    USERS o|--o{ PRODUCTION_BATCHES : records
    USERS o|--o{ CASH_TRANSACTIONS : records
    USERS o|--o{ STOCK_MOVEMENTS : records

    SUPPLIERS ||--o{ PURCHASES : supplies
    PURCHASES ||--o{ PURCHASE_ITEMS : contains
    PRODUCTS ||--o{ PURCHASE_ITEMS : purchased
    PRODUCT_UNITS ||--o{ PURCHASE_ITEMS : measured_in

    PRODUCTION_BATCHES ||--o{ PRODUCTION_BATCH_INPUTS : consumes
    PRODUCTION_BATCHES ||--o{ PRODUCTION_BATCH_OUTPUTS : produces
    PRODUCTION_BATCHES ||--o{ PRODUCTION_BATCH_COSTS : incurs
    PRODUCTS ||--o{ PRODUCTION_BATCH_INPUTS : input_product
    PRODUCTS ||--o{ PRODUCTION_BATCH_OUTPUTS : output_product
    CASH_TRANSACTIONS o|--o| PRODUCTION_BATCH_COSTS : pays

    PRODUCTS ||--o{ PRODUCT_UNITS : offers
    UNITS ||--o{ PRODUCT_UNITS : defines
    PRODUCTS ||--o{ STOCK_MOVEMENTS : moves

    CUSTOMERS o|--o{ WEB_ORDERS : requests
    WEB_ORDERS ||--o{ WEB_ORDER_ITEMS : contains
    PRODUCTS ||--o{ WEB_ORDER_ITEMS : ordered
    PRODUCT_UNITS ||--o{ WEB_ORDER_ITEMS : measured_in

    CUSTOMERS o|--o{ SALES : buys
    WEB_ORDERS o|--o| SALES : converts_to
    SALES ||--o{ SALE_ITEMS : contains
    PRODUCTS ||--o{ SALE_ITEMS : sold
    PRODUCT_UNITS ||--o{ SALE_ITEMS : measured_in

    PURCHASES ||--o{ PURCHASE_PAYMENTS : paid_by
    SALES ||--o{ SALE_PAYMENTS : paid_by
    CASH_TRANSACTIONS ||--o| PURCHASE_PAYMENTS : records
    CASH_TRANSACTIONS ||--o| SALE_PAYMENTS : records
```

## Aturan penyimpanan

- Saldo stok tidak disimpan sebagai angka yang diedit langsung. Saldo kg
  dihitung dari penjumlahan `stock_movements.quantity_kg`; nilai biaya mengikuti
  `unit_cost_per_kg` pada setiap pergerakan.
- Movement masuk memakai kuantitas positif dan movement keluar memakai
  kuantitas negatif. Kolom sumber pada movement menunjuk ke transaksi asal.
- HPP rata-rata tertimbang dihitung oleh service dari nilai dan kuantitas stok
  yang tersedia. Penjualan menyimpan snapshot HPP pada `sale_items`.
- Total hutang/piutang dihitung dari nilai invoice dikurangi pembayaran yang
  terkait. Pembayaran parsial direkam sebagai transaksi kas dan penghubung
  invoice.
- Pesanan website berstatus permintaan dan tidak mengubah stok. Stok baru
  berubah setelah pesanan dikonfirmasi menjadi penjualan.
- Biaya batch dibagi ke hasil giling berdasarkan proporsi nilai jual estimasi
  tiap hasil.
