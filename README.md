# Fake News Detection using NLP

Full-stack **NLP fake-news classifier**: **Laravel** web UI + **FastAPI** API + **scikit-learn** (TF–IDF + logistic regression).

**Repository:** [github.com/Zohaibanw34/Fake-News-detection-using-NLP](https://github.com/Zohaibanw34/Fake-News-detection-using-NLP)

## Layout

| Path | Role |
|------|------|
| `api/` | FastAPI app (`uvicorn api.main:app`) |
| `train_model.py` | Train / save `model.pkl`, `vectorizer.pkl`, `model_meta.json` |
| `tests/` | Python `unittest` (API + NLP utils) |
| `fake-news-laravel/` | Laravel UI, history, CSV export |
| `data/` | Datasets — see `data/README.md` (large ISOT CSVs are downloaded locally, not in Git) |

## Quick start

### 1. Data

Add `data/True.csv` and `data/Fake.csv` (see `data/README.md`), then train:

```bash
python -m pip install -r requirements.txt
python train_model.py
```

Optional Pakistan profile:

```bash
python train_model.py --profile pakistan
```

Match Laravel `NLP_TEXT_PROFILE` in `.env` to `model_meta.json` → `profile`.

### 2. NLP API

From **this folder** (parent of `api/`):

```bash
uvicorn api.main:app --host 127.0.0.1 --port 8000
```

### 3. Laravel app

```bash
cd fake-news-laravel
copy .env.example .env   # Windows: copy; set APP_KEY via php artisan key:generate
php artisan key:generate
composer install
php artisan migrate
```

In `.env`, set **`ML_API_URL`** to your API (e.g. `http://127.0.0.1:8000`).

```bash
php artisan serve
```

Open the app, use **“Test evidence & sample data”** for documented test inputs and suite references.

### Tests

- Python: `python -m unittest discover -s tests -v` (repo root)
- Laravel: `composer test` (in `fake-news-laravel`)
- Optional: `.\run_all_tests.ps1` (Windows, repo root)

## License

Use and modify per your course / organization policy.
