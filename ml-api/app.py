from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from pathlib import Path

import joblib

from text_preprocessing import preprocessing_teks as preprocess_text


# =========================================================
# Inisialisasi FastAPI
# =========================================================
app = FastAPI(
    title="API Klasifikasi Produk UMKM",
    description="API untuk klasifikasi kategori produk UMKM menggunakan TF-IDF dan Decision Tree",
    version="1.1"
)


# =========================================================
# Load file pipeline model
# =========================================================
BASE_DIR = Path(__file__).resolve().parent
MODEL_PATH = BASE_DIR / "pipeline_decision_tree_umkm.pkl"

if not MODEL_PATH.exists():
    raise FileNotFoundError(
        "File pipeline_decision_tree_umkm.pkl tidak ditemukan di folder ml-api"
    )

pipeline_model = joblib.load(MODEL_PATH)

model = pipeline_model["model"]
tfidf = pipeline_model["tfidf"]
kamus_normalisasi = pipeline_model.get("kamus_normalisasi", {})
model_metadata = pipeline_model.get("metadata", {})

MIN_MODEL_CONFIDENCE = 70.0
MIN_KNOWN_TFIDF_FEATURES = 2


def preprocessing_teks(teks: str) -> str:
    return preprocess_text(teks, kamus_normalisasi)


ATURAN_BOBOT = {
    "perikanan": {
        "bibit ikan": 12,
        "benih ikan": 12,
        "pakan ikan": 12,
        "pelet ikan": 12,
        "ikan hidup": 10,
        "ikan segar": 8,
        "ikan beku": 8,
        "siap tebar": 10,
        "kolam ikan": 10,
        "budidaya ikan": 10,
        "air tawar": 7,
        "air laut": 7,
        "siap olah": 5,
        "lele": 6,
        "nila": 6,
        "gurame": 6,
        "mujair": 6,
        "patin": 6,
        "udang": 6,
        "urang": 6,
        "cumi": 6,
        "pelet": 8,
        "pakan": 8,
        "kolam": 6,
        "tambak": 7,
        "tangkap": 6,
        "budidaya": 6,
        "sentrat": 5,
        "pur": 5,
        "sungai": 4,
        "laut": 4,
        "sepat": 5,
        "jaer": 5,
        "iwak": 5,
        "ikan": 1,
        "konsumsi": 1,
    },
    "pertanian": {
        "bibit sayur": 12,
        "bibit pohon": 12,
        "bibit buah": 12,
        "benih sayur": 12,
        "benih pohon": 12,
        "benih buah": 12,
        "hasil panen": 10,
        "obat hama": 10,
        "obat wereng": 10,
        "media tanam": 10,
        "bibit": 8,
        "benih": 8,
        "tanam": 8,
        "tanaman": 8,
        "pupuk": 9,
        "obat": 7,
        "hama": 8,
        "wereng": 10,
        "padi": 8,
        "gabah": 8,
        "lahan": 7,
        "panen": 7,
        "npk": 9,
        "urea": 9,
        "kompos": 8,
        "pestisida": 9,
        "herbisida": 9,
        "fungisida": 9,
        "fungsida": 9,
        "rumput": 5,
        "tanah": 6,
        "ladang": 6,
        "subur": 6,
        "unggul": 5,
        "karet": 7,
        "batang": 5,
        "akar": 5,
        "daun": 3,
        "buah": 4,
        "kebun": 7,
        "tumbuh": 6,
        "sekam": 7,
        "sayuran": 5,
        "dipanen": 6,
        "petani": 7,
        "pekebun": 7,
        "kimia": 4,
        "organik": 5,
        "alami": 3,
        "berkualitas": 2,
        "terjamin": 2,
        "pilihan": 2,
        "kangkung": 3,
        "bayam": 3,
        "sawi": 3,
        "cabai": 3,
        "tomat": 3,
        "terong": 3,
        "kacang": 3,
        "hijau": 2,
        "matang": 1,
        "pari": 2,
    },
    "kerajinan": {
        "buatan tangan": 10,
        "batok kelapa": 9,
        "tempurung kelapa": 9,
        "manik-manik": 9,
        "bambu": 8,
        "rotan": 8,
        "tikar": 8,
        "tompo": 8,
        "tampah": 8,
        "besek": 8,
        "capil": 8,
        "caping": 8,
        "pintu": 8, "jendela": 8, "meja": 8, "kursi":8, "risban": 8, "amben": 8,
        "anyam": 8,
        "anyaman": 9,
        "bilik": 9,
        "tikar": 8,
        "tompo": 10,
        "tampah": 10,
        "nyiru": 10,
        "tampi": 10,
        "kerajinan": 10,
        "pengrajin": 9,
        "ukir": 8,
        "ukiran": 8,
        "rajut": 7,
        "miniatur": 7,
        "sangkar": 7,
        "tirai": 6,
        "kalung": 6,
        "gelang": 6,
        "anting": 6,
        "bros": 6,
        "lidi": 5,
        "sabut": 5,
        "karya": 5,
        "seni": 5,
        "dekorasi": 5,
        "hiasan": 7,
        "souvenir": 7,
        "suvenir": 7,
        "kayu": 6,
        "tas": 5,
        "dompet": 5,
        "rapih": 4,
        "rapi": 4,
        "unik": 4,
        "cantik": 4,
        "estetik": 4,
        "kuat": 3,
        "elegan": 3,
        "natural": 3,
        "klasik": 3,
        "modern": 3,
        "kreatif": 4,
        "tradisional": 3,
    },
    "makanan": {
        "bakso ikan": 14,
        "kerupuk ikan": 14,
        "lauk pauk": 10,
        "sayur daun": 8,
        "sayur matang": 10,
        "siap makan": 12,
        "siap santap": 12,
        "ikan goreng": 12,
        "ikan bakar": 12,
        "ikan asap": 10,
        "ikan pindang": 10,
        "nugget ikan": 12,
        "sayur": 14,
        "oseng": 9,
        "tumis": 9,
        "goreng": 8,
        "rebus": 7,
        "kukus": 7,
        "bakar": 7,
        "panggang": 7,
        "asap": 5,
        "masak": 8,
        "olahan": 7,
        "hidangan": 7,
        "lauk": 8,
        "makan": 8,
        "makanan": 9,
        "sarapan": 7,
        "cemilan": 7,
        "camilan": 7,
        "jajanan": 7,
        "snack": 7,
        "kuliner": 7,
        "gorengan": 8,
        "bakso": 10,
        "keripik": 9,
        "kerupuk": 9,
        "peyek": 8,
        "kue": 9,
        "nasi": 9,
        "sambal": 8,
        "sate": 8,
        "molen": 8,
        "pecel": 8,
        "pempek": 9,
        "siomay": 9,
        "nugget": 8,
        "pindang": 8,
        "presto": 8,
        "dendeng": 8,
        "seruit": 8,
        "martabak": 8,
        "orek": 7,
        "dimsum": 8,
        "tempoyak": 8,
        "putu": 8,
        "apem": 8,
        "serabi": 8,
        "bolu": 9,
        "sale": 7,
        "brownis": 8,
        "nagasari": 8,
        "kolak": 8,
        "bubur": 8,
        "klepon": 8,
        "tape": 7,
        "nastar": 8,
        "bakwan": 8,
        "risol": 8,
        "dadar": 7,
        "donat": 8,
        "roti": 8,
        "cireng": 8,
        "lemper": 8,
        "opor": 8,
        "sup": 7,
        "sop": 7,
        "gulai": 8,
        "rujak": 8,
        "balado": 8,
        "orak-arik": 8,
        "capcai": 7,
        "tempe": 6,
        "tahu": 6,
        "sosis": 6,
        "ayam": 7,
        "kambing": 7,
        "sapi": 7,
        "mie": 7,
        "sayur": 3,
        "nikmat": 5,
        "lezat": 5,
        "gurih": 5,
        "pedas": 5,
        "manis": 5,
        "asin": 4,
        "asam": 4,
        "pahit": 3,
        "renyah": 5,
        "krispy": 5,
        "crispy": 5,
        "crispat": 5,
        "kriuk": 5,
        "kenyal": 5,
        "lumer": 5,
        "seger": 4,
        "uenak": 5,
        "mantab": 5,
        "legit": 5,
        "empuk": 5,
        "hangat": 4,
        "matang": 6,
        "higienis": 3,
        "higenis": 3,
        "porsi": 4,
        "kemasan": 3,
        "topping": 3,
        "toping": 3,
        "tepung": 4,
        "gula": 4,
        "garam": 4,
        "santen": 4,
        "santan": 5,
        "coklat": 5,
        "keju": 5,
        "susu": 5,
        "telur": 5,
        "daging": 6,
        "kuah": 5,
        "kaldu": 5,
        "bumbu": 5,
        "rasa": 4,
        "bening": 4,
        "ungkep": 6,
        "bacem": 6,
        "urap": 7,
        "kulup": 6,
        "kulupan": 6,
        "rendang": 9,
        "es": 6,
        "jus": 6,
        "popcorn": 7,
        "begizi": 4,
        "bergizi": 4,
    },
}


def cocok_kata(teks_bersih: str, kata: str) -> bool:
    tokens = set(teks_bersih.split())

    if " " in kata:
        return kata in teks_bersih

    return kata in tokens


def hitung_skor_aturan(teks_bersih: str):
    skor = {
        "makanan": 0,
        "perikanan": 0,
        "pertanian": 0,
        "kerajinan": 0,
    }

    kata_terdeteksi = {
        "makanan": [],
        "perikanan": [],
        "pertanian": [],
        "kerajinan": [],
    }

    for kategori, daftar_kata in ATURAN_BOBOT.items():
        for kata, bobot in daftar_kata.items():
            if cocok_kata(teks_bersih, kata):
                skor[kategori] += bobot
                kata_terdeteksi[kategori].append(kata)

    return skor, kata_terdeteksi


def aturan_kategori(teks_bersih: str):
    skor, kata_terdeteksi = hitung_skor_aturan(teks_bersih)
    kategori_tertinggi = max(skor, key=skor.get)
    skor_tertinggi = skor[kategori_tertinggi]

    if skor_tertinggi > 0:
        return kategori_tertinggi, skor, kata_terdeteksi

    return None, skor, kata_terdeteksi


# =========================================================
# Format request dari Laravel
# =========================================================
class ProdukRequest(BaseModel):
    nama_produk: str
    deskripsi_produk: str


# =========================================================
# Endpoint utama untuk cek API
# =========================================================
@app.get("/")
def index():
    return {
        "status": "success",
        "message": "API Klasifikasi Produk UMKM aktif",
        "kategori": ["makanan", "kerajinan", "pertanian", "perikanan"],
        "model": model_metadata,
    }


@app.get("/model-info")
def model_info():
    return {
        "status": "success",
        "metadata": model_metadata,
        "classes": [str(kelas) for kelas in model.classes_],
    }


# =========================================================
# Endpoint prediksi kategori produk
# =========================================================
@app.post("/predict")
def predict_produk(data: ProdukRequest):
    try:
        nama_produk = data.nama_produk.strip()
        deskripsi_produk = data.deskripsi_produk.strip()

        if nama_produk == "" or deskripsi_produk == "":
            raise HTTPException(
                status_code=400,
                detail="nama_produk dan deskripsi_produk tidak boleh kosong"
            )

        # Format teks harus sama seperti saat training di Google Colab
        teks_produk = nama_produk + " " + nama_produk + " " + deskripsi_produk

        # Preprocessing
        teks_bersih = preprocessing_teks(teks_produk)

        kategori_aturan, skor_aturan, kata_terdeteksi = aturan_kategori(teks_bersih)

        if kategori_aturan is not None:
            detail_probabilitas = {
                str(kelas): (100.0 if str(kelas) == kategori_aturan else 0.0)
                for kelas in model.classes_
            }

            return {
                "status": "success",
                "nama_produk": nama_produk,
                "deskripsi_produk": deskripsi_produk,
                "teks_bersih": teks_bersih,
                "kategori": kategori_aturan,
                "skor_kepercayaan": 100.0,
                "probabilitas": detail_probabilitas,
                "sumber_prediksi": "aturan_berbobot",
                "fitur_dikenali": None,
                "butuh_kategori_cadangan": False,
                "alasan_kategori_cadangan": None,
                "skor_aturan": skor_aturan,
                "kata_terdeteksi": kata_terdeteksi
            }

        # TF-IDF
        teks_tfidf = tfidf.transform([teks_bersih])
        fitur_dikenali = int(teks_tfidf.nnz)

        # Prediksi kategori
        kategori_prediksi = model.predict(teks_tfidf)[0]

        # Probabilitas/skor kepercayaan
        probabilitas = model.predict_proba(teks_tfidf)[0]
        skor_kepercayaan = max(probabilitas) * 100

        detail_probabilitas = {}
        for kelas, nilai in zip(model.classes_, probabilitas):
            detail_probabilitas[kelas] = round(float(nilai * 100), 2)

        alasan_kategori_cadangan = None
        if fitur_dikenali < MIN_KNOWN_TFIDF_FEATURES:
            alasan_kategori_cadangan = "Fitur teks produk terlalu sedikit dikenali oleh model."
        elif skor_kepercayaan < MIN_MODEL_CONFIDENCE:
            alasan_kategori_cadangan = "Skor kepercayaan model rendah."

        return {
            "status": "success",
            "nama_produk": nama_produk,
            "deskripsi_produk": deskripsi_produk,
            "teks_bersih": teks_bersih,
            "kategori": kategori_prediksi,
            "skor_kepercayaan": round(float(skor_kepercayaan), 2),
            "probabilitas": detail_probabilitas,
            "sumber_prediksi": "decision_tree",
            "fitur_dikenali": fitur_dikenali,
            "butuh_kategori_cadangan": alasan_kategori_cadangan is not None,
            "alasan_kategori_cadangan": alasan_kategori_cadangan,
            "ambang_kepercayaan": MIN_MODEL_CONFIDENCE,
            "ambang_fitur_dikenali": MIN_KNOWN_TFIDF_FEATURES,
            "skor_aturan": skor_aturan,
            "kata_terdeteksi": kata_terdeteksi
        }

    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(
            status_code=500,
            detail=f"Terjadi kesalahan saat prediksi: {str(e)}"
        )
