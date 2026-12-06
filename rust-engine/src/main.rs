use std::io::{Read, Write};
use std::net::{TcpListener, TcpStream};
use std::thread;

fn main() {
    let addr = std::env::var("RUST_ENGINE_BIND").unwrap_or_else(|_| "127.0.0.1:8085".to_string());
    let listener = TcpListener::bind(&addr).expect("Gagal bind port Rust Engine");
    println!("LaundryKu Rust Engine listening on http://{}", addr);

    for stream in listener.incoming().flatten() {
        thread::spawn(move || handle_client(stream));
    }
}

fn handle_client(mut stream: TcpStream) {
    let mut buffer = [0_u8; 8192];
    let bytes_read = match stream.read(&mut buffer) {
        Ok(n) if n > 0 => n,
        _ => return,
    };

    let req = String::from_utf8_lossy(&buffer[..bytes_read]);
    let first_line = req.lines().next().unwrap_or("");
    let mut parts = first_line.split_whitespace();
    let method = parts.next().unwrap_or("GET");
    let path = parts.next().unwrap_or("/");
    let body = req.split("\r\n\r\n").nth(1).unwrap_or("").trim();

    let (status, json_body) = match (method, path) {
        ("GET", "/health") => (
            "200 OK",
            r#"{"status":"ok","engine":"laundryku-rust","version":"1.0.0"}"#.to_string(),
        ),
        ("POST", "/calculate") => handle_calculate(body),
        ("POST", "/verify-signature") => handle_constant_time_eq(body),
        _ => ("404 Not Found", r#"{"error":"Route not found"}"#.to_string()),
    };

    let response = format!(
        "HTTP/1.1 {}\r\nContent-Type: application/json\r\nContent-Length: {}\r\nConnection: close\r\n\r\n{}",
        status,
        json_body.len(),
        json_body
    );
    let _ = stream.write_all(response.as_bytes());
    let _ = stream.flush();
}

fn extract_f64(json: &str, key: &str, default: f64) -> f64 {
    let pattern = format!("\"{}\":", key);
    if let Some(idx) = json.find(&pattern) {
        let rest = json[idx + pattern.len()..].trim_start();
        let num_str: String = rest
            .chars()
            .take_while(|c| c.is_ascii_digit() || *c == '.' || *c == '-')
            .collect();
        return num_str.parse::<f64>().unwrap_or(default);
    }
    default
}

fn extract_str(json: &str, key: &str) -> String {
    let pattern = format!("\"{}\":\"", key);
    if let Some(idx) = json.find(&pattern) {
        let rest = &json[idx + pattern.len()..];
        if let Some(end) = rest.find('"') {
            return rest[..end].to_string();
        }
    }
    String::new()
}

fn haversine_km(lat1: f64, lon1: f64, lat2: f64, lon2: f64) -> f64 {
    let r = 6371.0_f64;
    let d_lat = (lat2 - lat1).to_radians();
    let d_lon = (lon2 - lon1).to_radians();
    let a = (d_lat / 2.0).sin().powi(2)
        + lat1.to_radians().cos() * lat2.to_radians().cos() * (d_lon / 2.0).sin().powi(2);
    let c = 2.0 * a.sqrt().atan2((1.0 - a).sqrt());
    (r * c * 100.0).round() / 100.0
}

fn handle_calculate(body: &str) -> (&'static str, String) {
    let outlet_lat = extract_f64(body, "outlet_lat", -6.7058);
    let outlet_lng = extract_f64(body, "outlet_lng", 108.4744);
    let target_lat = extract_f64(body, "target_lat", outlet_lat);
    let target_lng = extract_f64(body, "target_lng", outlet_lng);
    let raw_qty = extract_f64(body, "qty", 3.0);
    let min_qty = extract_f64(body, "min_qty", 3.0);
    let unit_price = extract_f64(body, "unit_price", 7000.0);
    let max_radius = extract_f64(body, "max_radius_km", 8.0);
    let is_kg = !body.contains("\"unit\":\"pcs\"") && !body.contains("\"unit\":\"pasang\"");

    let qty = raw_qty.max(min_qty);
    let billable_qty = if is_kg { (qty * 2.0).ceil() / 2.0 } else { qty.ceil() };
    let subtotal = (billable_qty * unit_price).round() as i64;
    let distance_km = haversine_km(outlet_lat, outlet_lng, target_lat, target_lng);
    let within_radius = distance_km <= max_radius;
    let shipping_fee = if !within_radius {
        0
    } else if distance_km <= 2.0 {
        3000
    } else if distance_km <= 5.0 {
        7000
    } else {
        12000
    };

    (
        "200 OK",
        format!(
            r#"{{"engine":"rust","billable_qty":{:.2},"subtotal_services":{},"distance_km":{:.2},"within_radius":{},"shipping_fee":{}}}"#,
            billable_qty, subtotal, distance_km, within_radius, shipping_fee
        ),
    )
}

fn handle_constant_time_eq(body: &str) -> (&'static str, String) {
    let expected = extract_str(body, "expected");
    let provided = extract_str(body, "provided");
    let mut diff = expected.len() ^ provided.len();
    for (a, b) in expected.bytes().zip(provided.bytes()) {
        diff |= (a ^ b) as usize;
    }
    ("200 OK", format!(r#"{{"matched":{}}}"#, diff == 0))
}
