export default {
  name: 'fr',
  el: {
    breadcrumb: {
      label: 'Fil d’Ariane'
    },

    colorpicker: {
      confirm: 'OK',
      clear: 'Effacer',
      defaultLabel: 'sélecteur de couleur',
      description: 'La couleur actuelle est {color}. Appuyez sur Entrée pour sélectionner une nouvelle couleur.',
      alphaLabel: 'Choisir la valeur alpha',
      alphaDescription: 'Alpha {alpha}, la couleur actuelle est {color}',
      hueLabel: 'Choisir la teinte',
      hueDescription: 'Teinte {hue}, la couleur actuelle est {color}',
      svLabel: 'Choisir la saturation et la luminosité',
      svDescription: 'Saturation {saturation}, luminosité {brightness}, la couleur actuelle est {color}',
      predefineDescription: 'Sélectionner {value} comme couleur'
    },

    datepicker: {
      now: 'Maintenant',
      today: 'Aujourd’hui',
      cancel: 'Annuler',
      clear: 'Effacer',
      confirm: 'OK',
      dateTablePrompt: 'Utilisez les touches fléchées puis Entrée pour sélectionner le jour du mois',
      monthTablePrompt: 'Utilisez les touches fléchées puis Entrée pour sélectionner le mois',
      yearTablePrompt: 'Utilisez les touches fléchées puis Entrée pour sélectionner l’année',
      selectedDate: 'Date sélectionnée',
      selectDate: 'Sélectionner une date',
      selectTime: 'Sélectionner une heure',
      startDate: 'Date de début',
      startTime: 'Heure de début',
      endDate: 'Date de fin',
      endTime: 'Heure de fin',
      prevYear: 'Année précédente',
      nextYear: 'Année suivante',
      prevMonth: 'Mois précédent',
      nextMonth: 'Mois suivant',
      year: '',
      month1: 'Janvier',
      month2: 'Février',
      month3: 'Mars',
      month4: 'Avril',
      month5: 'Mai',
      month6: 'Juin',
      month7: 'Juillet',
      month8: 'Août',
      month9: 'Septembre',
      month10: 'Octobre',
      month11: 'Novembre',
      month12: 'Décembre',

      weeks: {
        sun: 'Dim',
        mon: 'Lun',
        tue: 'Mar',
        wed: 'Mer',
        thu: 'Jeu',
        fri: 'Ven',
        sat: 'Sam'
      },

      weeksFull: {
        sun: 'Dimanche',
        mon: 'Lundi',
        tue: 'Mardi',
        wed: 'Mercredi',
        thu: 'Jeudi',
        fri: 'Vendredi',
        sat: 'Samedi'
      },

      months: {
        jan: 'Jan',
        feb: 'Fév',
        mar: 'Mar',
        apr: 'Avr',
        may: 'Mai',
        jun: 'Juin',
        jul: 'Juil',
        aug: 'Août',
        sep: 'Sep',
        oct: 'Oct',
        nov: 'Nov',
        dec: 'Déc'
      }
    },

    inputNumber: {
      decrease: 'Diminuer la valeur',
      increase: 'Augmenter la valeur'
    },

    select: {
      loading: 'Chargement...',
      noMatch: 'Aucune donnée correspondante',
      noData: 'Aucune donnée disponible',
      placeholder: 'Sélectionner'
    },

    mention: {
      loading: 'Chargement...'
    },

    dropdown: {
      toggleDropdown: 'Afficher ou masquer la liste déroulante'
    },

    cascader: {
      noMatch: 'Aucune donnée correspondante',
      loading: 'Chargement...',
      placeholder: 'Sélectionner',
      noData: 'Aucune donnée disponible'
    },

    pagination: {
      goto: 'Aller à',
      pagesize: '/page',
      total: 'Total : {total}',
      pageClassifier: '',
      page: 'Page',
      prev: 'Aller à la page précédente',
      next: 'Aller à la page suivante',
      currentPage: 'Page {pager}',
      prevPages: '{pager} pages précédentes',
      nextPages: '{pager} pages suivantes',
      deprecationWarning: 'Des utilisations obsolètes ont été détectées. Veuillez consulter la documentation de el-pagination pour plus de détails.'
    },

    dialog: {
      close: 'Fermer cette boîte de dialogue'
    },

    drawer: {
      close: 'Fermer ce panneau'
    },

    messagebox: {
      title: 'Message',
      confirm: 'OK',
      cancel: 'Annuler',
      error: 'Saisie invalide',
      close: 'Fermer cette boîte de dialogue'
    },

    upload: {
      deleteTip: 'Appuyez sur Suppr pour supprimer',
      delete: 'Supprimer',
      preview: 'Aperçu',
      continue: 'Continuer'
    },

    slider: {
      defaultLabel: 'Curseur entre {min} et {max}',
      defaultRangeStartLabel: 'Choisir la valeur de début',
      defaultRangeEndLabel: 'Choisir la valeur de fin'
    },

    table: {
      emptyText: 'Aucune donnée disponible',
      confirmFilter: 'Confirmer',
      resetFilter: 'Réinitialiser',
      clearFilter: 'Tout',
      sumText: 'Total',
      selectAllLabel: 'Sélectionner toutes les lignes',
      selectRowLabel: 'Sélectionner cette ligne',
      expandRowLabel: 'Développer cette ligne',
      collapseRowLabel: 'Réduire cette ligne',
      sortLabel: 'Trier par {column}',
      filterLabel: 'Filtrer par {column}'
    },

    tag: {
      close: 'Fermer cette étiquette'
    },

    tour: {
      next: 'Suivant',
      previous: 'Précédent',
      finish: 'Terminer',
      close: 'Fermer cette boîte de dialogue'
    },

    tree: {
      emptyText: 'Aucune donnée disponible'
    },

    transfer: {
      noMatch: 'Aucune donnée correspondante',
      noData: 'Aucune donnée disponible',
      titles: ['Liste 1', 'Liste 2'],
      filterPlaceholder: 'Saisir un mot-clé',
      noCheckedFormat: '{total} éléments',
      hasCheckedFormat: '{checked}/{total} sélectionnés'
    },

    image: {
      error: 'ÉCHEC DU CHARGEMENT'
    },

    pageHeader: {
      title: 'Retour'
    },

    popconfirm: {
      confirmButtonText: 'Oui',
      cancelButtonText: 'Non'
    },

    carousel: {
      leftArrow: 'Flèche gauche du carrousel',
      rightArrow: 'Flèche droite du carrousel',
      indicator: 'Passer à l’élément {index} du carrousel'
    },

    inputOTP: {
      groupLabel: 'Saisie du code OTP',
      defaultLabel: 'Veuillez saisir le caractère {index} du code OTP'
    }
  }
}
