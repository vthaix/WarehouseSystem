// Nút "Dán ảnh": lấy ảnh đang có trong clipboard (ảnh vừa chụp màn hình hoặc vừa sao chép)
// và trả về dạng File, giống như người dùng tự chọn file. Ảnh quá 5 MB được nén lại cho vừa.
(function () {
  const MAX_BYTES = 5 * 1024 * 1024;
  const ACCEPTED = ["image/png", "image/jpeg", "image/webp"];

  function loadImage(blob) {
    return new Promise((resolve, reject) => {
      const image = new Image();
      const url = URL.createObjectURL(blob);
      image.onload = () => {
        URL.revokeObjectURL(url);
        resolve(image);
      };
      image.onerror = () => {
        URL.revokeObjectURL(url);
        reject(Error("Không đọc được ảnh trong clipboard."));
      };
      image.src = url;
    });
  }

  function toJpeg(image, scale) {
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
    const context = canvas.getContext("2d");
    context.fillStyle = "#fff";
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    return new Promise((resolve) => canvas.toBlob(resolve, "image/jpeg", 0.88));
  }

  async function fitSize(blob) {
    if (ACCEPTED.includes(blob.type) && blob.size <= MAX_BYTES) return blob;
    const image = await loadImage(blob);
    let scale = 1;
    for (let attempt = 0; attempt < 6; attempt++) {
      const smaller = await toJpeg(image, scale);
      if (smaller && smaller.size <= MAX_BYTES) return smaller;
      scale *= 0.75;
    }
    throw Error("Ảnh trong clipboard quá lớn, không nén được xuống 5 MB.");
  }

  window.readClipboardImages = async function () {
    if (!navigator.clipboard?.read)
      throw Error("Trình duyệt này chưa hỗ trợ nút Dán ảnh. Hãy dùng ô chọn file.");
    let items;
    try {
      items = await navigator.clipboard.read();
    } catch (error) {
      if (error?.name === "NotAllowedError")
        throw Error("Trình duyệt chưa cho phép đọc clipboard. Hãy bấm Cho phép khi được hỏi rồi bấm Dán ảnh lại.");
      throw Error("Clipboard chưa có ảnh. Hãy chụp màn hình hoặc sao chép ảnh rồi bấm Dán ảnh.");
    }
    const files = [];
    for (const item of items) {
      const type = item.types.find((t) => t.startsWith("image/"));
      if (!type) continue;
      const blob = await fitSize(await item.getType(type));
      const extension = blob.type.split("/")[1] || "png";
      files.push(new File([blob], `anh-dan-${Date.now()}.${extension}`, { type: blob.type }));
    }
    if (!files.length)
      throw Error("Clipboard chưa có ảnh. Hãy chụp màn hình hoặc sao chép ảnh rồi bấm Dán ảnh.");
    return files;
  };
})();
