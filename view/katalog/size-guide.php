<!-- TABELA VELICINA - iskacuci prozor.
     Ukljucuje se u page-footer.php, pa postoji na svakoj stranici.
     Otvara ga svaki link ili dugme sa atributom data-size-guide (public/js/size-guide.js). -->
<dialog class="size_guide" id="size-guide" aria-labelledby="size-guide-title">
  <div class="size_guide_inner">
    <div class="size_guide_head">
        <h2 id="size-guide-title">Size guide</h2>
        <button type="button" class="size_guide_close" data-size-guide-close aria-label="Close">&times;</button>
    </div>
    <p class="size_guide_note">Measurements are in centimeters. If you are between sizes, choose the larger size.</p>
    <table class="size_guide_table">
        <thead>
            <tr>
                <th scope="col">Size</th>
                <th scope="col">EU</th>
                <th scope="col">Bust</th>
                <th scope="col">Waist</th>
                <th scope="col">Hips</th>
            </tr>
        </thead>
        <tbody>
            <tr><th scope="row">XS</th><td>34</td><td>80–84</td><td>62–66</td><td>88–92</td></tr>
            <tr><th scope="row">S</th><td>36</td><td>84–88</td><td>66–70</td><td>92–96</td></tr>
            <tr><th scope="row">M</th><td>38</td><td>88–92</td><td>70–74</td><td>96–100</td></tr>
            <tr><th scope="row">L</th><td>40</td><td>92–98</td><td>74–80</td><td>100–106</td></tr>
            <tr><th scope="row">XL</th><td>42</td><td>98–104</td><td>80–86</td><td>106–112</td></tr>
        </tbody>
    </table>
  </div>
</dialog>
 