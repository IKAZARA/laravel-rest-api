<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ApiController extends Controller
{
    public function getData(Request $request)
    {
        // UPGRADE 1: Validasi Super Ketat
        $validator = Validator::make($request->all(), [
            // Wajib berupa file, ekstensi csv/txt, dan ukuran maksimal 2MB (2048 KB)
            'dataset' => 'required|file|mimes:csv,txt|max:2048',
            // Input tanggal tidak boleh sembarang teks, wajib sesuai format kalender
            'tanggal' => 'required|date_format:m/d/Y'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal. Pastikan format file dan tanggal sudah benar.',
                'errors' => $validator->errors() // Menampilkan detail error ke client
            ], 422); // HTTP 422 Unprocessable Entity lebih tepat secara standar API
        }

        $tanggal_input = $request->input('tanggal');
        $file = $request->file('dataset');
        $hasil = [];

        // UPGRADE 2: Eksekusi Pembacaan File yang Memory-Safe
        $handle = fopen($file->getRealPath(), "r");
        
        if ($handle) {
            // Membaca baris pertama (Header) tanpa memuat seluruh file ke RAM
            $headerLine = fgets($handle);
            $headerLine = preg_replace('/\x{FEFF}/u', '', trim($headerLine)); 
            
            if (str_starts_with($headerLine, '"') && str_ends_with($headerLine, '"')) {
                $headerLine = substr($headerLine, 1, -1);
            }
            $headerLine = str_replace('""', '"', $headerLine);
            $headers = str_getcsv($headerLine);

            // Membaca baris data satu per satu secara bergiliran (Streaming file)
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if(empty($line)) continue;
                
                if (str_starts_with($line, '"') && str_ends_with($line, '"')) {
                     $line = substr($line, 1, -1);
                }
                $line = str_replace('""', '"', $line);
                
                $row = str_getcsv($line);
                
                if (count($headers) == count($row)) {
                    $rowData = array_combine($headers, $row);
                    
                    // UPGRADE 3: Proses filtering dilakukan langsung di dalam iterasi
                    if (isset($rowData['Date']) && $rowData['Date'] === $tanggal_input) {
                        $hasil[] = $rowData;
                    }
                }
            }
            fclose($handle);
        } else {
            // UPGRADE 4: Menyembunyikan jejak sistem dari client jika terjadi error server
            Log::error("Gagal membuka file CSV dari IP: " . $request->ip());
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan internal pada server saat membaca file.'
            ], 500);
        }

        if (empty($hasil)) {
            return response()->json([
                'status' => 'error',
                'message' => "Data untuk tanggal $tanggal_input tidak ditemukan."
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => array_values($hasil)
        ], 200);
    }
}