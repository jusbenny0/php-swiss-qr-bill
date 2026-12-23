#!/bin/bash
# compare.sh <before> <after> <report>
same=0; tdiff=0; pdiff=0; : > "$3"
for a in "$2"/*.pdf; do n=$(basename "$a" .pdf); b="$1/$n.pdf"
  pdftotext -layout "$b" b.txt; pdftotext -layout "$a" a.txt
  pdftoppm -r 80 -png -singlefile "$b" b; pdftoppm -r 80 -png -singlefile "$a" a
  t=same; p=same; cmp -s a.txt b.txt || t=DIFF; cmp -s a.png b.png || p=DIFF
  echo "$n text=$t pixels=$p" >> "$3"
  [ $t = DIFF ] && diff b.txt a.txt | grep '^[<>]' | sed 's/  */ /g' >> "$3"
  grep -nE 'text\.(paymentPart|creditor|reference|additionalInformation|currency|amount|receipt|acceptancePoint|separate|payableBy)' a.txt | sed 's/  */ /g;s/^/RAWKEY /' >> "$3"
  cp a.png "$2/$n.png"; cp b.png "$1/$n.png"
done
