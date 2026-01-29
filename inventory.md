# Inventory Excel Import Guide

## Opening Stock Import via Excel

This guide explains how to import opening stock (initial inventory) using Excel files for both Pharmacy and Supermarket categories.

---

## 📋 Excel Column Structure

### 🏥 **Pharmacy Category** (9 Columns)

| Column # | Column Name | Required | Description | Example |
|----------|-------------|----------|-------------|---------|
| 1 | **Medicine Name** | ✅ Yes | Full name of the medicine | `Paracetamol 500mg` |
| 2 | **Quantity** | ✅ Yes | Number of units in stock | `100` |
| 3 | **Unit Price** | ✅ Yes | Selling price per unit (in dollars) | `5.00` |
| 4 | **Purchase Price** | ✅ Yes | Cost per unit (in dollars) | `3.50` |
| 5 | **Medicine Type** | ✅ Yes | Dosage form (Tablet, Syrup, Injection, etc.) | `Tablet` |
| 6 | **Generic Name** | ⚪ Optional | Generic/chemical name | `Paracetamol` |
| 7 | **Manufacturer** | ⚪ Optional | Manufacturer company name | `ABC Pharma` |
| 8 | **Min Stock Level** | ⚪ Optional | Minimum stock threshold (default: 10) | `10` |
| 9 | **SKU** | ⚪ Optional | Stock Keeping Unit (auto-generated if empty) | `PAR-500` |

### 🛒 **Supermarket Category** (7 Columns)

| Column # | Column Name | Required | Description | Example |
|----------|-------------|----------|-------------|---------|
| 1 | **Product Name** | ✅ Yes | Full name of the product | `Cooking Oil` |
| 2 | **Quantity** | ✅ Yes | Number of units in stock | `50` |
| 3 | **Unit Price** | ✅ Yes | Selling price per unit (in dollars) | `8.00` |
| 4 | **Purchase Price** | ✅ Yes | Cost per unit (in dollars) | `6.00` |
| 5 | **Unit Type** | ✅ Yes | Unit of measurement | `liter` |
| 6 | **Min Stock Level** | ⚪ Optional | Minimum stock threshold (default: 10) | `10` |
| 7 | **SKU** | ⚪ Optional | Stock Keeping Unit (auto-generated if empty) | `SUP-OIL001` |

---

## 📝 Excel Examples

### Example 1: Pharmacy Category (5 Items)

```csv
Medicine Name,Quantity,Unit Price,Purchase Price,Medicine Type,Generic Name,Manufacturer,Min Stock,SKU
Paracetamol 500mg,100,5.00,3.50,Tablet,Paracetamol,ABC Pharma,10,PAR-500
Amoxicillin 250mg,75,8.50,6.00,Capsule,Amoxicillin,XYZ Pharma,15,AMO-250
Cough Syrup 100ml,50,12.00,9.00,Syrup,Codeine,MedCorp,5,COU-100
Vitamin C 1000mg,200,3.00,2.00,Tablet,Ascorbic Acid,HealthPlus,20,VIT-C
Antibiotic Injection,30,25.00,18.00,Injection,Ceftriaxone,PharmaInc,3,ANT-INJ
```

### Example 2: Supermarket Category (5 Items)

```csv
Product Name,Quantity,Unit Price,Purchase Price,Unit Type,Min Stock,SKU
Cooking Oil,50,8.00,6.00,liter,10,SUP-OIL001
Rice 5kg,30,15.00,12.00,kg,5,SUP-RICE5
Sugar 1kg,100,2.50,1.80,kg,20,SUP-SUG1
Milk 1L,75,3.50,2.50,liter,15,SUP-MILK1
Bread,200,1.00,0.70,piece,50,SUP-BREAD
```

---

## 📊 Detailed Column Descriptions

### **Common Columns (Both Categories)**

#### 1. **Name** (Column 1)
- **Pharmacy**: Medicine Name - Full commercial name of the medicine
- **Supermarket**: Product Name - Full name of the product
- **Required**: Yes
- **Format**: Text
- **Example**: `Paracetamol 500mg` or `Cooking Oil`

#### 2. **Quantity** (Column 2)
- **Description**: Number of units currently in stock
- **Required**: Yes
- **Format**: Integer (whole number)
- **Example**: `100`, `50`, `200`
- **Note**: Must be greater than 0

#### 3. **Unit Price** (Column 3)
- **Description**: Selling price per unit (what customers pay)
- **Required**: Yes
- **Format**: Decimal number (2 decimal places)
- **Example**: `5.00`, `8.50`, `12.00`
- **Note**: Must be greater than 0

#### 4. **Purchase Price** (Column 4)
- **Description**: Cost per unit (what you paid)
- **Required**: Yes
- **Format**: Decimal number (2 decimal places)
- **Example**: `3.50`, `6.00`, `9.00`
- **Note**: Must be greater than 0

---

### **Pharmacy-Specific Columns**

#### 5. **Medicine Type** (Column 5)
- **Description**: Dosage form or type of medicine
- **Required**: Yes
- **Format**: Text
- **Common Values**: 
  - `Tablet`
  - `Capsule`
  - `Syrup`
  - `Injection`
  - `Cream`
  - `Ointment`
  - `Drops`
  - `Spray`
- **Note**: If the type doesn't exist, it will be created automatically

#### 6. **Generic Name** (Column 6)
- **Description**: Generic/chemical name of the medicine
- **Required**: No (Optional)
- **Format**: Text
- **Example**: `Paracetamol`, `Amoxicillin`, `Ibuprofen`

#### 7. **Manufacturer** (Column 7)
- **Description**: Company that manufactures the medicine
- **Required**: No (Optional)
- **Format**: Text
- **Example**: `ABC Pharma`, `XYZ Pharmaceuticals`, `MedCorp`

#### 8. **Min Stock Level** (Column 8)
- **Description**: Minimum quantity before reorder alert
- **Required**: No (Optional, default: 10)
- **Format**: Integer
- **Example**: `10`, `15`, `20`

#### 9. **SKU** (Column 9)
- **Description**: Stock Keeping Unit (unique identifier)
- **Required**: No (Optional, auto-generated if empty)
- **Format**: Text (alphanumeric)
- **Example**: `PAR-500`, `AMO-250`
- **Note**: Must be unique. If empty, system auto-generates: `PHA-XXXXXXXX`

---

### **Supermarket-Specific Columns**

#### 5. **Unit Type** (Column 5)
- **Description**: Unit of measurement for the product
- **Required**: Yes
- **Format**: Text (must match one of the allowed values)
- **Allowed Values**:
  - `kg` - Kilogram
  - `liter` or `L` - Liter
  - `piece` - Individual piece
  - `box` - Box
  - `pack` - Pack
  - `bottle` - Bottle
  - `dozen` - Dozen (12 pieces)
  - `carton` - Carton
- **Example**: `liter`, `kg`, `piece`

#### 6. **Min Stock Level** (Column 6)
- **Description**: Minimum quantity before reorder alert
- **Required**: No (Optional, default: 10)
- **Format**: Integer
- **Example**: `10`, `20`, `50`

#### 7. **SKU** (Column 7)
- **Description**: Stock Keeping Unit (unique identifier)
- **Required**: No (Optional, auto-generated if empty)
- **Format**: Text (alphanumeric)
- **Example**: `SUP-OIL001`, `SUP-RICE5`
- **Note**: Must be unique. If empty, system auto-generates: `SUP-XXXXXXXX`

---

## 🚀 How to Use

### Step 1: Select Category
- Choose either **Pharmacy** or **Supermarket** category in the form

### Step 2: Select Stock Type
- Select **Opening Stock** (not Purchased Stock)

### Step 3: Download Template
- Click **"Download Excel Template"** button
- The template will match your selected category

### Step 4: Fill Excel File
- Open the downloaded template
- Fill in your inventory data following the column structure
- **Important**: Keep the header row as is
- Fill data starting from row 2

### Step 5: Upload Excel File
- Click **"Choose File"** and select your filled Excel file
- Supported formats: `.xlsx`, `.xls`, `.csv`

### Step 6: Submit
- Click **"Record Purchase"** button
- System will import all products and create opening stock entries

---

## ✅ Validation Rules

### Required Fields (Both Categories)
- ✅ Name (Medicine/Product Name)
- ✅ Quantity (must be > 0)
- ✅ Unit Price (must be > 0)
- ✅ Purchase Price (must be > 0)

### Pharmacy Additional Requirements
- ✅ Medicine Type (must be provided)

### Supermarket Additional Requirements
- ✅ Unit Type (must be one of: kg, liter, piece, box, pack, bottle, dozen, carton)

### Optional Fields
- ⚪ Generic Name (Pharmacy only)
- ⚪ Manufacturer (Pharmacy only)
- ⚪ Min Stock Level (defaults to 10)
- ⚪ SKU (auto-generated if not provided)

---

## ⚠️ Important Notes

1. **Header Row**: Always include the header row as the first row
2. **Data Rows**: Start your data from row 2
3. **Empty Rows**: Empty rows will be skipped
4. **SKU Uniqueness**: If you provide SKU, it must be unique across all products
5. **Category Match**: Make sure your Excel file matches the selected category
6. **File Size**: Maximum file size is 10MB
7. **File Format**: Supports `.xlsx`, `.xls`, and `.csv` formats
8. **Opening Stock Only**: This import is only for opening stock, not regular purchases

---

## 📋 Complete Example Files

### Pharmacy Example (CSV Format)
```csv
Medicine Name,Quantity,Unit Price,Purchase Price,Medicine Type,Generic Name,Manufacturer,Min Stock,SKU
Paracetamol 500mg,100,5.00,3.50,Tablet,Paracetamol,ABC Pharma,10,PAR-500
Amoxicillin 250mg,75,8.50,6.00,Capsule,Amoxicillin,XYZ Pharma,15,AMO-250
Cough Syrup 100ml,50,12.00,9.00,Syrup,Codeine,MedCorp,5,COU-100
Vitamin C 1000mg,200,3.00,2.00,Tablet,Ascorbic Acid,HealthPlus,20,VIT-C
Antibiotic Injection,30,25.00,18.00,Injection,Ceftriaxone,PharmaInc,3,ANT-INJ
```

### Supermarket Example (CSV Format)
```csv
Product Name,Quantity,Unit Price,Purchase Price,Unit Type,Min Stock,SKU
Cooking Oil,50,8.00,6.00,liter,10,SUP-OIL001
Rice 5kg,30,15.00,12.00,kg,5,SUP-RICE5
Sugar 1kg,100,2.50,1.80,kg,20,SUP-SUG1
Milk 1L,75,3.50,2.50,liter,15,SUP-MILK1
Bread,200,1.00,0.70,piece,50,SUP-BREAD
```

---

## 🔍 Troubleshooting

### Common Errors

1. **"Missing required fields"**
   - Check that all required columns are filled
   - Verify Quantity, Unit Price, and Purchase Price are numbers > 0

2. **"Medicine Type is required for Pharmacy items"**
   - Make sure column 5 (Medicine Type) is filled for Pharmacy category

3. **"Unit Type is required for Supermarket items"**
   - Make sure column 5 (Unit Type) is filled for Supermarket category
   - Verify it's one of the allowed values

4. **"SKU already exists"**
   - The SKU you provided is already in use
   - Leave SKU empty to auto-generate, or use a different unique SKU

5. **"Excel file is empty or could not be parsed"**
   - Check file format (.xlsx, .xls, or .csv)
   - Verify file is not corrupted
   - Make sure there's data beyond the header row

---

## 📞 Support

If you encounter any issues with Excel import, please:
1. Check the browser console (F12) for errors
2. Check Laravel logs (`storage/logs/laravel.log`)
3. Verify your Excel file matches the required format
4. Ensure all required fields are filled

---

**Last Updated**: January 2025




