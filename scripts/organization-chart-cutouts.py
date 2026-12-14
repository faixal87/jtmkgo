"""Make background-free, evenly framed portraits for the organization chart.

Runs offline on a workstation (the production server is too small for the model):

    pip install "rembg[cpu]" pillow
    python scripts/organization-chart-cutouts.py <photo> [<photo> ...] --out <folder>

Copy the results to storage/app/public/organization-chart/ on the server. Each file keeps the name of its source
photo, which is how App\\Services\\StaffPortraits pairs them up. The source photos are never changed.
"""

import argparse
from pathlib import Path

import numpy as np
from PIL import Image
from rembg import new_session, remove

SIZE = 480


def cut_out(photo: Image.Image, session) -> Image.Image:
    rgb = np.asarray(photo.convert("RGB"), dtype=np.float32)
    alpha = np.asarray(remove(photo.convert("RGB"), session=session, only_mask=True), dtype=np.float32) / 255
    alpha = np.clip((alpha - 0.06) / 0.88, 0, 1)

    # Soft edges still carry the studio backdrop, which shows as a pale halo on a strong colour. Subtract it.
    backdrop = np.median(rgb[alpha < 0.01], axis=0) if (alpha < 0.01).any() else np.full(3, 255, np.float32)
    weight = np.clip(alpha, 0.15, 1)[..., None]
    rgb = np.clip((rgb - (1 - weight) * backdrop) / weight, 0, 255)

    return Image.fromarray(np.dstack([rgb, alpha * 255]).astype(np.uint8), "RGBA")


def frame(person: Image.Image) -> Image.Image:
    """Square crop with the head at the same size and height in every portrait."""
    solid = np.asarray(person)[..., 3] > 128
    rows = np.flatnonzero(solid.sum(axis=1) > person.width * 0.04)
    top = int(rows[0])

    # Head width: the widest row within half a head-width of the crown, found by repeated refinement.
    head = person.width * 0.4
    for _ in range(12):
        band = solid[top : top + max(int(head * 0.75), 4)]
        head = float(np.percentile(band.sum(axis=1), 95))
    columns = np.flatnonzero(solid[top : top + int(head * 0.75)].any(axis=0))
    centre = (columns[0] + columns[-1]) / 2

    # A head already cropped by the photo gets no headroom, so the round frame hides the flat cut.
    headroom = 0.0 if solid[0].sum() > head * 0.2 else 0.1
    side = min(
        head * 2.05,
        # Never run past the bottom of the photo, or the torso would end in mid-air.
        (person.height - top) / (1 - headroom),
        # Nor past its sides where the shoulders are; there the round frame is 85% of its full width.
        2 * min(centre, person.width - centre) / 0.85,
    )
    left, upper = centre - side / 2, top - side * headroom

    return person.transform((SIZE, SIZE), Image.Transform.AFFINE, (side / SIZE, 0, left, 0, side / SIZE, upper), Image.Resampling.BICUBIC)


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("photos", nargs="+", type=Path)
    parser.add_argument("--out", required=True, type=Path)
    parser.add_argument("--model", default="birefnet-portrait")
    args = parser.parse_args()

    args.out.mkdir(parents=True, exist_ok=True)
    session = new_session(args.model, providers=["CPUExecutionProvider"])

    for photo in args.photos:
        target = args.out / f"{photo.stem}.webp"
        frame(cut_out(Image.open(photo), session)).save(target, quality=88, method=6)
        print(target)


if __name__ == "__main__":
    main()
