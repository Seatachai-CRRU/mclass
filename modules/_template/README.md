# Module Template

## วิธีสร้าง Module ใหม่

1. Copy โฟลเดอร์ `_template/` เป็นชื่อ module ของคุณ
2. แก้ `manifest.json` ให้ตรงกับ module
3. สร้างไฟล์ PHP ตาม `url` ใน manifest
4. ไปที่ `/admin/modules.php` → กด Register
5. Toggle Active → Sidebar แสดงเมนู

## โครงสร้าง manifest.json

```json
{
  "key": "unique_key",
  "name": "ชื่อ Module",
  "version": "1.0.0",
  "author": "ชื่อผู้พัฒนา",
  "description": "คำอธิบาย",
  "menus": [
    {
      "label": "เมนูที่แสดง",
      "icon": "bi-icon-name",
      "url": "/admin/path"
    }
  ]
}
```

## Bootstrap Icons

ใช้ชื่อจาก https://icons.getbootstrap.com/

ตัวอย่าง: `bi-puzzle`, `bi-file-earmark`, `bi-collection`

## ตัวอย่าง Module จริง

- `portfolio_module`: `modules/portfolio/`
- `document_module`: `modules/document/`
