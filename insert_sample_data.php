<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

$database = new Database();
$conn = $database->getConnection();

// Sample products data
$products = [
    [
        'name' => 'Wireless Mechanical Keyboard',
        'description' => 'RGB backlit mechanical keyboard with wireless connectivity and programmable keys',
        'price' => 8500.00,
        'stock' => 15,
        'category' => 'Keyboards',
        'image_url' => 'https://images.unsplash.com/photo-1541140532154-b024d705b90a?w=400'
    ],
    [
        'name' => 'Gaming Mouse RGB',
        'description' => 'High precision gaming mouse with customizable RGB lighting and 6 programmable buttons',
        'price' => 6500.00,
        'stock' => 20,
        'category' => 'Mice',
        'image_url' => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=400'
    ],
    [
        'name' => '27-inch 4K Monitor',
        'description' => 'Ultra HD monitor with IPS panel, 99% sRGB color gamut, and slim bezels',
        'price' => 45000.00,
        'stock' => 8,
        'category' => 'Monitors',
        'image_url' => 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?w=400'
    ],
    [
        'name' => 'Noise Cancelling Headphones',
        'description' => 'Wireless headphones with active noise cancellation and 30-hour battery life',
        'price' => 12500.00,
        'stock' => 12,
        'category' => 'Audio',
        'image_url' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400'
    ],
    [
        'name' => 'Webcam 1080p HD',
        'description' => 'Full HD webcam with built-in microphone and automatic light correction',
        'price' => 7500.00,
        'stock' => 18,
        'category' => 'Webcams',
        'image_url' => 'https://images.unsplash.com/photo-1581291518633-83b4ebd1d83e?w=400'
    ],
    [
        'name' => 'USB-C Hub 7-in-1',
        'description' => 'Multi-port hub with HDMI, USB 3.0, SD card reader, and Ethernet ports',
        'price' => 5500.00,
        'stock' => 25,
        'category' => 'Adapters',
        'image_url' => 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400'
    ],
    [
        'name' => 'External SSD 1TB',
        'description' => 'Portable solid state drive with USB 3.2 Gen 2 and 1050MB/s read speed',
        'price' => 18000.00,
        'stock' => 10,
        'category' => 'Storage',
        'image_url' => 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400'
    ],
    [
        'name' => 'Ergonomic Office Chair',
        'description' => 'Executive office chair with lumbar support, adjustable height, and mesh back',
        'price' => 22000.00,
        'stock' => 6,
        'category' => 'Furniture',
        'image_url' => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=400'
    ],
    [
        'name' => 'Wireless Charging Pad',
        'description' => 'Fast wireless charger with LED indicator and anti-slip surface',
        'price' => 3500.00,
        'stock' => 30,
        'category' => 'Chargers',
        'image_url' => 'https://images.unsplash.com/photo-1609091839311-d5365f2e0c5a?w=400'
    ],
    [
        'name' => 'Bluetooth Speaker',
        'description' => 'Portable waterproof speaker with 360° sound and 12-hour playtime',
        'price' => 9500.00,
        'stock' => 14,
        'category' => 'Audio',
        'image_url' => 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=400'
    ],
    [
        'name' => 'Gaming Headset',
        'description' => 'Surround sound gaming headset with noise-cancelling microphone',
        'price' => 8800.00,
        'stock' => 16,
        'category' => 'Audio',
        'image_url' => 'https://images.unsplash.com/photo-1599669454699-248893623464?w=400'
    ],
    [
        'name' => 'Laptop Stand Aluminum',
        'description' => 'Adjustable laptop stand with ventilation and portable design',
        'price' => 4200.00,
        'stock' => 22,
        'category' => 'Accessories',
        'image_url' => 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=400'
    ],
    [
        'name' => 'Mechanical Numeric Keypad',
        'description' => 'Wireless numeric keypad with mechanical switches for accounting',
        'price' => 3800.00,
        'stock' => 19,
        'category' => 'Keyboards',
        'image_url' => 'https://images.unsplash.com/photo-1541140532154-b024d705b90a?w=400'
    ],
    [
        'name' => 'USB Microphone',
        'description' => 'Studio-quality USB condenser microphone for streaming and recording',
        'price' => 11200.00,
        'stock' => 9,
        'category' => 'Audio',
        'image_url' => 'https://images.unsplash.com/photo-1599658880436-444c5a6f90ec?w=400'
    ],
    [
        'name' => 'Monitor Arm Mount',
        'description' => 'Gas spring monitor arm with full motion and cable management',
        'price' => 6800.00,
        'stock' => 11,
        'category' => 'Accessories',
        'image_url' => 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=400'
    ],
    [
        'name' => 'Wireless Presenter',
        'description' => 'Professional presentation remote with laser pointer and USB receiver',
        'price' => 2900.00,
        'stock' => 28,
        'category' => 'Accessories',
        'image_url' => 'https://images.unsplash.com/photo-1586953208448-b95a79798f07?w=400'
    ],
    [
        'name' => 'Desk Lamp LED',
        'description' => 'Smart desk lamp with adjustable brightness and color temperature',
        'price' => 5200.00,
        'stock' => 17,
        'category' => 'Furniture',
        'image_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400'
    ],
    [
        'name' => 'Portable Projector',
        'description' => 'Mini portable projector with 1080p support and built-in speaker',
        'price' => 28500.00,
        'stock' => 5,
        'category' => 'Projectors',
        'image_url' => 'https://images.unsplash.com/photo-1593341646782-e0b495cff86d?w=400'
    ],
    [
        'name' => 'Network Switch 8-Port',
        'description' => 'Gigabit Ethernet switch with plug-and-play setup',
        'price' => 7800.00,
        'stock' => 13,
        'category' => 'Networking',
        'image_url' => 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400'
    ],
    [
        'name' => 'External DVD Writer',
        'description' => 'USB 3.0 external DVD drive for laptops and desktops',
        'price' => 6200.00,
        'stock' => 7,
        'category' => 'Storage',
        'image_url' => 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400'
    ]
];

// Sample services data
$services = [
    [
        'name' => 'Web Development',
        'description' => 'Professional website development using modern frameworks like React, Vue, and Angular. Responsive design, SEO optimization, and cross-browser compatibility.',
        'price' => 150000.00,
        'category' => 'Development',
        'image_url' => 'https://images.unsplash.com/photo-1627398242454-45a1465c2479?w=400'
    ],
    [
        'name' => 'Software Engineering',
        'description' => 'Custom software solutions, system architecture design, and enterprise application development with scalable and maintainable code.',
        'price' => 200000.00,
        'category' => 'Development',
        'image_url' => 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?w=400'
    ],
    [
        'name' => 'Data Analysis',
        'description' => 'Statistical analysis, data visualization, and insights generation using tools like Python, R, and Tableau.',
        'price' => 120000.00,
        'category' => 'Data Science',
        'image_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400'
    ],
    [
        'name' => 'Machine Learning',
        'description' => 'Building predictive models, recommendation systems, and AI solutions using scikit-learn, TensorFlow, and PyTorch.',
        'price' => 250000.00,
        'category' => 'AI/ML',
        'image_url' => 'https://images.unsplash.com/photo-1555949963-aa79dcee981c?w=400'
    ],
    [
        'name' => 'Deep Learning',
        'description' => 'Neural network development, computer vision, natural language processing, and complex pattern recognition systems.',
        'price' => 300000.00,
        'category' => 'AI/ML',
        'image_url' => 'https://images.unsplash.com/photo-1677442135135-416f8aa26a5b?w=400'
    ],
    [
        'name' => 'Artificial Intelligence',
        'description' => 'AI strategy consulting, intelligent automation, chatbot development, and cognitive computing solutions.',
        'price' => 350000.00,
        'category' => 'AI/ML',
        'image_url' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?w=400'
    ],
    [
        'name' => 'Python Programming',
        'description' => 'Python application development, scripting, automation, and backend services using Django and Flask frameworks.',
        'price' => 100000.00,
        'category' => 'Programming',
        'image_url' => 'https://images.unsplash.com/photo-1526318472351-c75fcf070305?w=400'
    ],
    [
        'name' => 'Java Development',
        'description' => 'Enterprise Java applications, Spring Boot microservices, and Android app development.',
        'price' => 180000.00,
        'category' => 'Programming',
        'image_url' => 'https://images.unsplash.com/photo-1547658719-da2b51169166?w=400'
    ],
    [
        'name' => 'JavaScript Development',
        'description' => 'Frontend and backend JavaScript development using Node.js, Express, React, and Vue.js.',
        'price' => 130000.00,
        'category' => 'Programming',
        'image_url' => 'https://images.unsplash.com/photo-1627398242454-45a1465c2479?w=400'
    ],
    [
        'name' => 'Database Management',
        'description' => 'Database design, optimization, and management for MySQL, PostgreSQL, MongoDB, and MSSQL Server.',
        'price' => 95000.00,
        'category' => 'Database',
        'image_url' => 'https://images.unsplash.com/photo-1543946607-9464c9c73b8e?w=400'
    ],
    [
        'name' => 'Engineering Draughting',
        'description' => 'Technical drawings, CAD designs, and engineering documentation for mechanical and electrical systems.',
        'price' => 85000.00,
        'category' => 'Engineering',
        'image_url' => 'https://images.unsplash.com/photo-1581092580497-e0d23cbdf1dc?w=400'
    ],
    [
        'name' => 'Architectural Draughting',
        'description' => 'Architectural plans, building designs, and construction documentation using AutoCAD and Revit.',
        'price' => 90000.00,
        'category' => 'Architecture',
        'image_url' => 'https://images.unsplash.com/photo-1545235617-9465d2a55698?w=400'
    ],
    [
        'name' => 'Autodesk 3D Rendering',
        'description' => 'High-quality 3D visualizations, architectural renderings, and product modeling using 3ds Max and Maya.',
        'price' => 110000.00,
        'category' => 'Design',
        'image_url' => 'https://images.unsplash.com/photo-1618005198919-d3d4b5a92ead?w=400'
    ],
    [
        'name' => 'Graphic Design',
        'description' => 'Logo design, branding, marketing materials, and digital graphics using Adobe Creative Suite.',
        'price' => 75000.00,
        'category' => 'Design',
        'image_url' => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?w=400'
    ],
    [
        'name' => 'R Programming',
        'description' => 'Statistical analysis, data science, and research computing using R and RStudio.',
        'price' => 105000.00,
        'category' => 'Programming',
        'image_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400'
    ],
    [
        'name' => 'PHP Development',
        'description' => 'Web application development using PHP, Laravel, Symfony, and WordPress customization.',
        'price' => 95000.00,
        'category' => 'Programming',
        'image_url' => 'https://images.unsplash.com/photo-1607799279861-4dd421887fb3?w=400'
    ],
    [
        'name' => 'SQL Database Development',
        'description' => 'Database design, query optimization, stored procedures, and complex SQL solutions.',
        'price' => 88000.00,
        'category' => 'Database',
        'image_url' => 'https://images.unsplash.com/photo-1543946607-9464c9c73b8e?w=400'
    ],
    [
        'name' => 'MongoDB Development',
        'description' => 'NoSQL database design, document modeling, and MongoDB aggregation pipelines.',
        'price' => 92000.00,
        'category' => 'Database',
        'image_url' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=400'
    ],
    [
        'name' => 'PostgreSQL Development',
        'description' => 'Advanced PostgreSQL database solutions, JSONB operations, and geospatial queries.',
        'price' => 98000.00,
        'category' => 'Database',
        'image_url' => 'https://images.unsplash.com/photo-1543946607-9464c9c73b8e?w=400'
    ],
    [
        'name' => 'MS SQL Server Development',
        'description' => 'Enterprise database solutions using Microsoft SQL Server, SSIS, and SSRS reporting.',
        'price' => 102000.00,
        'category' => 'Database',
        'image_url' => 'https://images.unsplash.com/photo-1543946607-9464c9c73b8e?w=400'
    ]
];

// Insert products
foreach ($products as $product) {
    // Download and save image
    $image_name = downloadImage($product['image_url'], 'products', $product['name']);
    
    $query = "INSERT INTO products (name, description, price, stock, image, category, status, created_at) 
              VALUES (:name, :description, :price, :stock, :image, :category, 1, NOW())";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':name', $product['name']);
    $stmt->bindParam(':description', $product['description']);
    $stmt->bindParam(':price', $product['price']);
    $stmt->bindParam(':stock', $product['stock']);
    $stmt->bindParam(':image', $image_name);
    $stmt->bindParam(':category', $product['category']);
    
    $stmt->execute();
}

// Insert services
foreach ($services as $service) {
    // Download and save image
    $image_name = downloadImage($service['image_url'], 'services', $service['name']);
    
    $query = "INSERT INTO services (name, description, price, image, category, status, created_at) 
              VALUES (:name, :description, :price, :image, :category, 1, NOW())";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':name', $service['name']);
    $stmt->bindParam(':description', $service['description']);
    $stmt->bindParam(':price', $service['price']);
    $stmt->bindParam(':image', $image_name);
    $stmt->bindParam(':category', $service['category']);
    
    $stmt->execute();
}

echo "Sample data inserted successfully!";

function downloadImage($url, $type, $name) {
    $upload_dir = $type == 'products' ? UPLOAD_PRODUCT : UPLOAD_SERVICE;
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $image_data = file_get_contents($url);
    if ($image_data === false) {
        return 'default.jpg';
    }
    
    $file_extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    $file_extension = $file_extension ?: 'jpg';
    
    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $name) . '.' . $file_extension;
    $filepath = $upload_dir . $filename;
    
    file_put_contents($filepath, $image_data);
    
    return $filename;
}
?>