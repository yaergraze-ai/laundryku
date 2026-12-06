# LaundryKu Rust Pricing & Geo Microservice

Microservice Rust murni tanpa ketergantungan crate eksternal (hanya stdlib Rust 2021) untuk perhitungan jarak Haversine, pembulatan 0,5 kg, pengecekan radius kurir, dan verifikasi signature constant-time.

## Menjalankan di Windows / Laragon

1. Install toolchain Rust resmi (`rustup` + `cargo`):
   ```powershell
   winget install Rustlang.Rustup
   ```
2. Jalankan engine Rust di port `8085`:
   ```powershell
   cd rust-engine
   cargo run --release
   ```
3. Laravel otomatis terhubung ke `RUST_ENGINE_URL=http://127.0.0.1:8085` melalui `App\Services\RustEngineClient`, dan melakukan fallback otomatis ke `PricingService` PHP jika engine Rust belum dinyalakan.
