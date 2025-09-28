function checkDiscount() {
  const now = new Date();
  const minute = now.getMinutes();
  const isOdd = minute % 2 === 1;

  const msg = isOdd
    ? "🎉 Discount available right now!"
    : "⏳ No discount at the moment. Try again next minute!";

  alert(msg);
}