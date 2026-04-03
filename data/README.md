# Data files

## ISOT-style news (default training profile)

Place **`True.csv`** and **`Fake.csv`** in this folder (`data/`). They are **not committed** to Git (large files). Common source: **ISOT / fake news** datasets (e.g. on Kaggle under names like *Fake News Detection* / ISOT fake and real news).

Expected columns match `train_model.py` (typically `title`, `text`, `subject`, `label`-style — see script for your profile).

## Pakistan profile (`data/pakistan/`)

Smaller seed CSVs may be included for the `pakistan` training profile; replace with your own labeled corpus for production use.

## Testing samples

`testing/verified_sample_articles.json` — paste-friendly texts referenced by automated tests and the Laravel “test evidence” page.
