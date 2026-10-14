"""
Script Pemotong Sprite Sheet Avatar Karakter Siswa SMP Islam Parung
Memotong sprite sheet menjadi avatar satuan persegi 360x360 PNG
Output: public/avatars/avatar_cowo_1.png .. avatar_cowo_24.png
        public/avatars/avatar_cewe_1.png .. avatar_cewe_28.png
"""

import os
import cv2

def crop_sprite_sheet(filename: str, gender_prefix: str, n_rows: int, n_cols: int, target_dim: int = 360):
    input_path = os.path.join('public', 'avatar', filename)
    output_dir = os.path.join('public', 'avatars')
    os.makedirs(output_dir, exist_ok=True)

    img = cv2.imread(input_path)
    if img is None:
        raise FileNotFoundError(f'File {input_path} tidak ditemukan.')

    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    _, binary = cv2.threshold(gray, 250, 255, cv2.THRESH_BINARY_INV)
    kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (15, 15))
    closed = cv2.morphologyEx(binary, cv2.MORPH_CLOSE, kernel)
    contours, _ = cv2.findContours(closed, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)

    boxes = [
        cv2.boundingRect(cnt)
        for cnt in contours
        if cv2.boundingRect(cnt)[2] > 100 and cv2.boundingRect(cnt)[3] > 100
    ]

    print(f'[{gender_prefix.upper()}] Terdeteksi {len(boxes)} karakter (target: {n_rows * n_cols})')

    # Urutkan berdasarkan baris (posisi vertikal)
    boxes.sort(key=lambda b: b[1] + b[3] / 2)
    sorted_boxes = []
    for r in range(n_rows):
        row = boxes[r * n_cols : (r + 1) * n_cols]
        # Urutkan kolom kiri ke kanan
        row.sort(key=lambda b: b[0])
        sorted_boxes.extend(row)

    generated = []
    for idx, (x, y, w, h) in enumerate(sorted_boxes, start=1):
        cx = x + w // 2
        cy = y + h // 2
        box_size = max(w, h) + 18

        x1 = cx - box_size // 2
        y1 = cy - box_size // 2
        x2 = x1 + box_size
        y2 = y1 + box_size

        pad_top = max(0, -y1)
        pad_bottom = max(0, y2 - img.shape[0])
        pad_left = max(0, -x1)
        pad_right = max(0, x2 - img.shape[1])

        crop = img[max(0, y1) : min(img.shape[0], y2), max(0, x1) : min(img.shape[1], x2)]
        if pad_top > 0 or pad_bottom > 0 or pad_left > 0 or pad_right > 0:
            crop = cv2.copyMakeBorder(
                crop, pad_top, pad_bottom, pad_left, pad_right,
                cv2.BORDER_CONSTANT, value=[255, 255, 255]
            )

        resized = cv2.resize(crop, (target_dim, target_dim), interpolation=cv2.INTER_AREA)
        out_name = f'avatar_{gender_prefix}_{idx}.png'
        out_path = os.path.join(output_dir, out_name)
        cv2.imwrite(out_path, resized)
        generated.append(out_path)

    print(f'[{gender_prefix.upper()}] Berhasil memotong {len(generated)} avatar ke {output_dir}')
    return generated

if __name__ == '__main__':
    crop_sprite_sheet('assetkaraktercowo.jpeg', 'cowo', 4, 6)
    crop_sprite_sheet('assetkaraktercewe.jpeg', 'cewe', 4, 7)
