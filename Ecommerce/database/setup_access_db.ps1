param(
    [switch]$Force
)

$ErrorActionPreference = "Stop"

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$DbPath = Join-Path $ScriptDir "ecommerce.accdb"

if (Test-Path $DbPath) {
    if ($Force) {
        Remove-Item $DbPath -Force
        Write-Host "Removed existing database: $DbPath"
    } else {
        Write-Host "Database already exists at: $DbPath (use -Force to recreate)"
        exit 0
    }
}

# Detect available ACE OLEDB provider
$Provider = $null
foreach ($candidate in @("Microsoft.ACE.OLEDB.16.0", "Microsoft.ACE.OLEDB.12.0")) {
    if (Test-Path "HKLM:\SOFTWARE\Classes\$candidate") {
        $Provider = $candidate
        break
    }
}

if (-not $Provider) {
    throw "Microsoft ACE OLEDB Provider (16.0 or 12.0) is not installed."
}

$ConnStr = "Provider=$Provider;Data Source=$DbPath;"
Write-Host "Creating MS Access database using $Provider..."

$Catalog = New-Object -ComObject ADOX.Catalog
$Catalog.Create($ConnStr) | Out-Null
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($Catalog) | Out-Null
$Catalog = $null

$Conn = New-Object -ComObject ADODB.Connection
$Conn.Open($ConnStr)

$Statements = @(
    @"
CREATE TABLE [users] (
    [user_id] COUNTER PRIMARY KEY,
    [full_name] TEXT(120) NOT NULL,
    [email] TEXT(180) NOT NULL,
    [password_hash] TEXT(255) NOT NULL,
    [role] TEXT(20) NOT NULL,
    [store_name] TEXT(150),
    [phone] TEXT(40),
    [address] MEMO,
    [city] TEXT(80),
    [created_at] DATETIME NOT NULL
)
"@,
    "CREATE UNIQUE INDEX [idx_users_email] ON [users] ([email])",

    @"
CREATE TABLE [categories] (
    [category_id] COUNTER PRIMARY KEY,
    [cat_name] TEXT(80) NOT NULL,
    [cat_slug] TEXT(80) NOT NULL,
    [cat_icon] TEXT(40)
)
"@,
    "CREATE UNIQUE INDEX [idx_categories_slug] ON [categories] ([cat_slug])",

    @"
CREATE TABLE [products] (
    [product_id] COUNTER PRIMARY KEY,
    [seller_id] INTEGER NOT NULL,
    [category_id] INTEGER NOT NULL,
    [title] TEXT(180) NOT NULL,
    [sku] TEXT(60),
    [price] DOUBLE NOT NULL,
    [stock_qty] INTEGER NOT NULL,
    [short_desc] TEXT(255),
    [description] MEMO,
    [image_path] TEXT(255),
    [is_active] INTEGER NOT NULL,
    [created_at] DATETIME NOT NULL,
    [updated_at] DATETIME NOT NULL,
    CONSTRAINT [fk_products_seller] FOREIGN KEY ([seller_id]) REFERENCES [users]([user_id]),
    CONSTRAINT [fk_products_category] FOREIGN KEY ([category_id]) REFERENCES [categories]([category_id])
)
"@,
    "CREATE INDEX [idx_products_seller] ON [products] ([seller_id])",
    "CREATE INDEX [idx_products_category] ON [products] ([category_id])",

    @"
CREATE TABLE [cart_items] (
    [cart_id] COUNTER PRIMARY KEY,
    [user_id] INTEGER NOT NULL,
    [product_id] INTEGER NOT NULL,
    [quantity] INTEGER NOT NULL,
    [added_at] DATETIME NOT NULL,
    CONSTRAINT [fk_cart_user] FOREIGN KEY ([user_id]) REFERENCES [users]([user_id]),
    CONSTRAINT [fk_cart_product] FOREIGN KEY ([product_id]) REFERENCES [products]([product_id])
)
"@,
    "CREATE UNIQUE INDEX [idx_cart_user_product] ON [cart_items] ([user_id], [product_id])",

    @"
CREATE TABLE [orders] (
    [order_id] COUNTER PRIMARY KEY,
    [order_number] TEXT(40) NOT NULL,
    [buyer_id] INTEGER NOT NULL,
    [total_amount] DOUBLE NOT NULL,
    [shipping_name] TEXT(120) NOT NULL,
    [shipping_phone] TEXT(40) NOT NULL,
    [shipping_address] MEMO NOT NULL,
    [shipping_city] TEXT(80) NOT NULL,
    [payment_method] TEXT(40) NOT NULL,
    [order_status] TEXT(30) NOT NULL,
    [order_notes] MEMO,
    [created_at] DATETIME NOT NULL,
    CONSTRAINT [fk_orders_buyer] FOREIGN KEY ([buyer_id]) REFERENCES [users]([user_id])
)
"@,
    "CREATE UNIQUE INDEX [idx_orders_number] ON [orders] ([order_number])",
    "CREATE INDEX [idx_orders_buyer] ON [orders] ([buyer_id])",

    @"
CREATE TABLE [order_items] (
    [order_item_id] COUNTER PRIMARY KEY,
    [order_id] INTEGER NOT NULL,
    [product_id] INTEGER NOT NULL,
    [seller_id] INTEGER NOT NULL,
    [product_title] TEXT(180) NOT NULL,
    [unit_price] DOUBLE NOT NULL,
    [quantity] INTEGER NOT NULL,
    [line_total] DOUBLE NOT NULL,
    [item_status] TEXT(30) NOT NULL,
    CONSTRAINT [fk_order_items_order] FOREIGN KEY ([order_id]) REFERENCES [orders]([order_id]),
    CONSTRAINT [fk_order_items_product] FOREIGN KEY ([product_id]) REFERENCES [products]([product_id]),
    CONSTRAINT [fk_order_items_seller] FOREIGN KEY ([seller_id]) REFERENCES [users]([user_id])
)
"@,
    "CREATE INDEX [idx_order_items_order] ON [order_items] ([order_id])",
    "CREATE INDEX [idx_order_items_seller] ON [order_items] ([seller_id])"
)

foreach ($sql in $Statements) {
    $Conn.Execute($sql) | Out-Null
}

$Conn.Close()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($Conn) | Out-Null
$Conn = $null
[GC]::Collect()
[GC]::WaitForPendingFinalizers()

Write-Host "Successfully created MS Access database at: $DbPath"
