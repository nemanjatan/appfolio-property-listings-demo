# AppFolio Property Listings Demo

WordPress plugin that displays property listings scraped from AppFolio.

## 📦 Plugin Information

- **Name**: AppFolio Property Listings Demo
- **Version**: 1.0.0
- **Author**: Nemanja Tanaskovic
- **Description**: Displays property listings scraped from AppFolio for Farmers Athens

## 📁 Files

- `appfolio-property-listings-demo.php` - Main plugin file
- `assets/style.css` - Frontend styles
- `assets/script.js` - Frontend JavaScript

## 🚀 Installation

### Via WordPress Admin:

1. Go to **Plugins** → **Add New** → **Upload Plugin**
2. Upload the plugin files
3. Click **Activate**

### Via FTP:

1. Upload the entire plugin folder to `/wp-content/plugins/`
2. Go to WordPress admin → **Plugins**
3. Find "AppFolio Property Listings Demo" and click **Activate**

## 📝 Usage

### Shortcode:

Add this shortcode to any page or post:

```
[appfolio_properties]
```

### With Options:

```
[appfolio_properties limit="12" show_filters="true"]
```

### Parameters:

- `limit` - Number of properties to display (default: all)
- `show_filters` - Show/hide filters (default: true)

## 🎨 Features

- ✅ Responsive grid layout
- ✅ Advanced filtering (price, bedrooms, search)
- ✅ Mobile-optimized design
- ✅ AJAX-powered frontend
- ✅ Custom post type for properties
- ✅ Admin interface for management

## 🔧 Technical Details

### Custom Post Type:
- **Type**: `appfolio_property`
- **Slug**: `/appfolio-property/`

### Custom Fields:
- `_property_price` - Monthly rent
- `_property_address` - Full address
- `_property_bedrooms` - Number of bedrooms
- `_property_bathrooms` - Number of bathrooms
- `_property_square_feet` - Square footage
- `_property_original_url` - Link to AppFolio listing
- `_property_images` - Image URLs (one per line)

### AJAX Endpoint:
- **Action**: `get_properties`
- **URL**: WordPress AJAX URL
- **Method**: POST
- **Nonce**: Required

## 🎯 Frontend Features

### Property Card Display:
- Property image with fallback
- Price prominently displayed
- Address and title
- Bedroom/bathroom count
- Square footage
- Property description
- View Details button
- Contact button

### Filtering:
- Price range dropdown
- Bedroom count filter
- Search bar for keywords
- Real-time filtering
- No page refresh

## 📱 Responsive Design

- **Desktop**: 3-column grid
- **Tablet**: 2-column grid
- **Mobile**: Single column
- All features work on all devices

## 🔄 Data Source

The plugin reads property data from:
- WordPress custom post type (manual entry)
- JSON file created by Python scraper
- AJAX endpoint for dynamic loading

## 🌐 Railway Deployment

This plugin is designed to work with the Python scraper on Railway:

1. Python scraper saves data to JSON
2. WordPress plugin reads from JSON
3. Properties display on website
4. Auto-updates every 4 hours

See parent directory's `/RAILWAY_DEPLOYMENT.md` for setup instructions.

## 🐛 Troubleshooting

### Properties Not Showing:
- Check plugin is activated
- Verify JSON file exists
- Check AJAX endpoint is accessible
- Clear WordPress cache

### Images Not Loading:
- Check image URLs are valid
- Verify CORS settings
- Test in browser console

### Filters Not Working:
- Check jQuery is loaded
- Verify JavaScript is enqueued
- Check browser console for errors

## 📞 Support

For issues or questions:
- Check WordPress error logs
- Test AJAX endpoints
- Verify plugin activation
- Check browser console

## 📄 License

This plugin is proprietary software developed for Farmers Athens.
